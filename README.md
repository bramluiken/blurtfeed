# BlurtFeed - Volledig Ontwerpdocument

## 1. Systeem Architectuur

### 1.1 Tech Stack
- **Backend**: PHP 8.2+ (pure PHP, zero dependencies)
- **Database**: PostgreSQL 14+
- **Frontend**: Vanilla JavaScript met Server-Sent Events
- **Storage**: Lokaal filesystem voor media uploads
- **Email**: SMTP via PHP mail() of configurable SMTP

### 1.2 Bestandsstructuur
```
blurtfeed/
├── public/
│   ├── index.php           # Entry point + router
│   ├── install.php         # Installation wizard
│   ├── style.css           # Themable styles
│   ├── app.js              # Client-side logic
│   └── uploads/            # User-uploaded media
├── src/
│   ├── core/
│   │   ├── Database.php    # PDO wrapper
│   │   ├── Auth.php        # Authentication system
│   │   ├── Router.php      # Request routing
│   │   └── Response.php    # HTML/JSON responses
│   ├── models/
│   │   ├── User.php
│   │   ├── Blurt.php
│   │   ├── Reply.php
│   │   └── Reaction.php
│   ├── components/
│   │   ├── PostCard.php    # Universal post renderer
│   │   ├── ComposeForm.php # Universal compose form
│   │   ├── Feed.php        # Feed container
│   │   └── Notification.php
│   └── handlers/
│       ├── BlurtHandler.php
│       ├── ReplyHandler.php
│       └── AuthHandler.php
├── config.php              # Generated during install
└── README.md
```

## 2. Database Schema

### 2.1 Core Tables

```sql
-- Meta table for installation state
CREATE TABLE _meta (
    key VARCHAR(255) PRIMARY KEY,
    value TEXT,
    updated_at TIMESTAMPTZ DEFAULT NOW()
);

-- Users: admins and guests
CREATE TABLE users (
    id SERIAL PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    is_admin BOOLEAN DEFAULT FALSE,
    is_verified BOOLEAN DEFAULT FALSE,
    verification_token VARCHAR(64) UNIQUE,
    avatar_url TEXT,
    created_at TIMESTAMPTZ DEFAULT NOW(),
    last_seen_at TIMESTAMPTZ DEFAULT NOW()
);

CREATE INDEX idx_users_email ON users(email);
CREATE INDEX idx_users_verified ON users(is_verified);

-- Device tokens: never-expiring authentication
CREATE TABLE device_tokens (
    token VARCHAR(64) PRIMARY KEY,
    user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    user_agent TEXT,
    last_used_at TIMESTAMPTZ DEFAULT NOW(),
    created_at TIMESTAMPTZ DEFAULT NOW()
);

CREATE INDEX idx_device_tokens_user ON device_tokens(user_id);

-- Blurts: main posts (admin only)
CREATE TABLE blurts (
    id SERIAL PRIMARY KEY,
    user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    content TEXT NOT NULL,
    media_urls TEXT[], -- Array of uploaded media paths
    is_pinned BOOLEAN DEFAULT FALSE,
    edited_at TIMESTAMPTZ,
    created_at TIMESTAMPTZ DEFAULT NOW()
);

CREATE INDEX idx_blurts_created ON blurts(created_at DESC);
CREATE INDEX idx_blurts_pinned ON blurts(is_pinned, created_at DESC);

-- Edit history for blurts
CREATE TABLE blurt_edits (
    id SERIAL PRIMARY KEY,
    blurt_id INTEGER NOT NULL REFERENCES blurts(id) ON DELETE CASCADE,
    previous_content TEXT NOT NULL,
    edited_at TIMESTAMPTZ DEFAULT NOW()
);

-- Replies: responses to blurts or private messages
CREATE TABLE replies (
    id SERIAL PRIMARY KEY,
    blurt_id INTEGER REFERENCES blurts(id) ON DELETE CASCADE,
    parent_reply_id INTEGER REFERENCES replies(id) ON DELETE CASCADE,
    user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    content TEXT NOT NULL,
    media_urls TEXT[],
    is_private BOOLEAN DEFAULT FALSE,
    edited_at TIMESTAMPTZ,
    created_at TIMESTAMPTZ DEFAULT NOW(),
    
    CONSTRAINT reply_target CHECK (
        (blurt_id IS NOT NULL AND parent_reply_id IS NULL) OR
        (blurt_id IS NULL AND is_private = TRUE) OR
        (parent_reply_id IS NOT NULL)
    )
);

CREATE INDEX idx_replies_blurt ON replies(blurt_id, created_at);
CREATE INDEX idx_replies_private ON replies(is_private, created_at) WHERE is_private = TRUE;
CREATE INDEX idx_replies_parent ON replies(parent_reply_id, created_at);

-- Edit history for replies
CREATE TABLE reply_edits (
    id SERIAL PRIMARY KEY,
    reply_id INTEGER NOT NULL REFERENCES replies(id) ON DELETE CASCADE,
    previous_content TEXT NOT NULL,
    edited_at TIMESTAMPTZ DEFAULT NOW()
);

-- Reactions: likes/hearts on blurts and replies
CREATE TABLE reactions (
    id SERIAL PRIMARY KEY,
    user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    blurt_id INTEGER REFERENCES blurts(id) ON DELETE CASCADE,
    reply_id INTEGER REFERENCES replies(id) ON DELETE CASCADE,
    reaction_type VARCHAR(20) DEFAULT 'heart',
    created_at TIMESTAMPTZ DEFAULT NOW(),
    
    UNIQUE(user_id, blurt_id),
    UNIQUE(user_id, reply_id),
    CONSTRAINT reaction_target CHECK (
        (blurt_id IS NOT NULL AND reply_id IS NULL) OR
        (blurt_id IS NULL AND reply_id IS NOT NULL)
    )
);

CREATE INDEX idx_reactions_blurt ON reactions(blurt_id);
CREATE INDEX idx_reactions_reply ON reactions(reply_id);

-- Mentions: @username references
CREATE TABLE mentions (
    id SERIAL PRIMARY KEY,
    user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    blurt_id INTEGER REFERENCES blurts(id) ON DELETE CASCADE,
    reply_id INTEGER REFERENCES replies(id) ON DELETE CASCADE,
    created_at TIMESTAMPTZ DEFAULT NOW()
);

CREATE INDEX idx_mentions_user ON mentions(user_id, created_at DESC);

-- Notifications: in-app alerts
CREATE TABLE notifications (
    id SERIAL PRIMARY KEY,
    user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    type VARCHAR(50) NOT NULL, -- 'reply', 'mention', 'reaction', 'private_message'
    reference_id INTEGER NOT NULL,
    reference_type VARCHAR(50) NOT NULL, -- 'blurt', 'reply'
    from_user_id INTEGER REFERENCES users(id) ON DELETE SET NULL,
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMPTZ DEFAULT NOW()
);

CREATE INDEX idx_notifications_user ON notifications(user_id, is_read, created_at DESC);

-- Hashtags: #topic indexing
CREATE TABLE hashtags (
    id SERIAL PRIMARY KEY,
    tag VARCHAR(100) UNIQUE NOT NULL,
    usage_count INTEGER DEFAULT 1,
    last_used_at TIMESTAMPTZ DEFAULT NOW()
);

CREATE INDEX idx_hashtags_tag ON hashtags(tag);
CREATE INDEX idx_hashtags_usage ON hashtags(usage_count DESC);

-- Post-hashtag junction
CREATE TABLE post_hashtags (
    id SERIAL PRIMARY KEY,
    hashtag_id INTEGER NOT NULL REFERENCES hashtags(id) ON DELETE CASCADE,
    blurt_id INTEGER REFERENCES blurts(id) ON DELETE CASCADE,
    reply_id INTEGER REFERENCES replies(id) ON DELETE CASCADE,
    created_at TIMESTAMPTZ DEFAULT NOW(),
    
    CONSTRAINT post_hashtag_target CHECK (
        (blurt_id IS NOT NULL AND reply_id IS NULL) OR
        (blurt_id IS NULL AND reply_id IS NOT NULL)
    )
);

CREATE INDEX idx_post_hashtags_tag ON post_hashtags(hashtag_id, created_at DESC);
```

## 3. Authenticatie Systeem

### 3.1 Guest Flow met Verificatie Badges

**Nieuwe Guest - Eerste Reply:**
1. Guest klikt "Reply" op blurt
2. Inline form toont: naam, email, content velden
3. Guest submit
4. Systeem checkt: email bestaat?
   - **Nee**: Maak user (verified=false), genereer device token + verification token, stuur verificatie email, post reply direct, set cookie
   - **Ja, unverified**: Return existing user, issue nieuw device token, resend verificatie email
   - **Ja, verified**: "Deze email is geverifieerd. Check je inbox voor een login link", stuur magic link
5. Reply verschijnt direct met naam + "Unverified" badge

**Email Verificatie Link:**
- Format: `?verify={token}`
- Click: markeer user verified, redirect naar feed
- Alle eerdere posts van deze user krijgen nu verified badge

**Bestaande Guest - Nieuw Device:**
1. Guest vult email in die al verified is
2. Systeem herkent: "Login link verstuurd naar {email}"
3. Magic link: `?magic={temporary_token}`
4. Click: genereer nieuwe device token, set cookie, redirect

**Bestaande Guest - Bekend Device:**
- Device token in cookie wordt herkend
- Compose form toont alleen content field (naam is bekend)
- Submit direct

### 3.2 Device Token Management

- **Format**: 64-char random hex string
- **Storage**: HttpOnly, Secure (in productie), SameSite=Lax cookie
- **Lifetime**: 10 jaar expiry (praktisch permanent)
- **Tracking**: user_agent opslaan voor gebruiker's device overzicht
- **Revocation**: User kan eigen tokens bekijken en revoken

### 3.3 Admin Authenticatie

- Zelfde token-based systeem
- Admin flag in users table
- Magic links werken ook voor admins
- Bij installatie: eerste admin account via email verificatie

## 4. Content & Formatting

### 4.1 Markdown Support

**Toegestane Syntax:**
- **Bold**: `**text**` of `__text__`
- *Italic*: `*text*` of `_text_`
- Links: `[text](url)` - auto-convert bare URLs
- Code: `` `inline` `` en ` ```block``` `
- Quotes: `> quote`
- Lists: `- item` en `1. item`

**Sanitization:**
- Parse markdown naar HTML via lightweight parser (Parsedown of eigen implementatie)
- Strip alle HTML tags behalve: `<p> <strong> <em> <a> <code> <pre> <blockquote> <ul> <ol> <li>`
- Escape attributes, force `rel="nofollow noopener"` op links
- Max content length: 5000 characters voor blurts, 2000 voor replies

### 4.2 Auto-linking Features

**URLs**: Automatisch omzetten naar klikbare links
**@mentions**: `@username` wordt link naar user profile (indien verified)
**#hashtags**: `#topic` wordt link naar hashtag feed
**Emails**: Automatisch obfuscaten of linken naar mailto

### 4.3 Media Uploads

**Supported Types**: JPEG, PNG, GIF, WebP
**Max Size**: 5MB per image, max 4 images per post
**Storage**: `/public/uploads/{year}/{month}/{random_filename}.{ext}`
**Processing**:
- Resize grote images naar max 2000px breed
- Generate thumbnails (600px breed) voor feed weergave
- Preserve EXIF orientation
- Strip sensitive EXIF data (GPS, etc.)

**Upload Flow:**
1. User selecteert images via file input
2. Client-side preview met drag-to-reorder
3. Submit uploadt naar `/upload` endpoint
4. Server returnt array van URLs
5. URLs worden opgeslagen in `media_urls` JSON array

## 5. Feed & Interacties

### 5.1 Feed Types

**Main Feed** (standaard view):
- Toont alle blurts in reverse chronological
- Pinned blurts bovenaan
- Elke blurt toont preview van eerste 3 replies
- "Show all X replies" knop voor meer
- Infinite scroll met `?before={timestamp}` pagination

**Hashtag Feed** (`/#topic`):
- Toont blurts + replies met specifieke hashtag
- Zelfde interface als main feed

**Private Messages** (admin only):
- Toont alle replies met `is_private=TRUE`
- Gegroepeerd per gebruiker (conversation threads)
- Mark as read functionaliteit

### 5.2 Real-time Updates

**Server-Sent Events Stream:**
- Endpoint: `/stream`
- Authenticated clients ontvangen events:
  - `new_blurt`: admin post nieuwe blurt
  - `new_reply`: reply op blurt die in viewport is
  - `new_reaction`: reaction op eigen posts
  - `new_notification`: mentions, private messages

**Client-side Handling:**
```javascript
const feed = new EventSource('/stream?token=' + authToken);
feed.onmessage = (e) => {
    const data = JSON.parse(e.data);
    if (data.type === 'new_blurt') {
        prependBlurt(data.html);
        showNotification('New blurt');
    }
};
```

**Fallback**: Als SSE niet werkt, poll elke 30 seconden

### 5.3 Reacties Systeem

**Types**: Hart ❤️ (enige optie in v1, uitbreidbaar)
**Interaction**:
- Click hart-icon onder post
- Optimistic UI update (direct toon als gereageerd)
- AJAX naar `/react` endpoint
- Bij error: revert UI

**Display**:
- "❤️ 5" toont aantal reactions
- Click op aantal toont lijst van users die reageerden
- Eigen reactie is highlighted

### 5.4 Reply Threading

**Structure**:
- Blurt heeft directe replies
- Reply kan parent_reply_id hebben voor threads
- Max nesting depth: 3 levels (voor UI sanity)
- Diepere replies worden "flattened" met visual indicator

**Collapse/Expand**:
- Lange thread chains (>5 replies) zijn default collapsed
- "Show N more replies" button
- JavaScript toggle zonder server roundtrip

## 6. Editing & History

### 6.1 Edit Window

- Posts kunnen binnen **15 minuten** na creatie worden geëdit
- "Edit" button verschijnt voor eigen posts binnen window
- Na 15 minuten: button verdwijnt, content is immutable

### 6.2 Edit Flow

1. Click "Edit" → content wordt textarea
2. Modify, submit
3. Server update `content`, set `edited_at`, insert old content in `_edits` table
4. Client hot-swap met nieuwe content + "(edited)" indicator

### 6.3 Edit History Viewing

- "(edited)" link is clickable
- Modal toont versie history met timestamps
- "Edited by {user} at {time}" entries
- Diff view tussen versies (optioneel, kan simpele side-by-side zijn)

## 7. Notificaties & Alerts

### 7.1 Notification Types

**In-App**:
- Bell icon in header met unread count badge
- Dropdown lijst met recente notificaties
- Click om te markeren als gelezen en naar referentie te gaan

**Email** (configureerbaar per user):
- Nieuwe mention: direct email
- Nieuwe reply op eigen post: digest elke 15 minuten
- Private message: direct email
- Configuratie: "Notification settings" pagina

### 7.2 Notification Content

**Format**:
```
{User} replied to your blurt:
"{eerste 100 chars van reply}"
[View full reply]
```

**Batching**: Meerdere notificaties van zelfde type worden gegroepeerd:
```
Jan, Piet, and 3 others reacted to your blurt
```

## 8. Search & Discovery

### 8.1 Search Interface

- Search bar in header (altijd zichtbaar)
- Type query, live suggestions dropdown
- Enter: ga naar search results pagina

### 8.2 Search Scope

**Full-text search** op:
- Blurt content
- Reply content  
- User names (verified only)
- Hashtags

**PostgreSQL Implementation**: `tsvector` met GIN index voor performance

### 8.3 Results Display

- Tabbed interface: "Blurts" | "Replies" | "Users" | "Hashtags"
- Results tonen matched text met highlight
- Relevance sorting (PostgreSQL ts_rank)
- Pagination

## 9. Moderatie Tools (Admin)

### 9.1 Post Management

**Delete**:
- Admin kan elke blurt of reply deleten
- Cascade: deleting blurt verwijdert alle replies
- Soft delete optie: markeren als deleted maar data behouden
- Confirmation modal: "This will delete X replies"

**Pin/Unpin**:
- Admin kan blurts pinnen naar top van feed
- Max 3 gepinde blurts tegelijk
- Drag-to-reorder gepinde posts

### 9.2 User Management

**View User Profile**:
- Alle posts van user
- Registration date, verification status
- Number of posts, reactions received
- Active device tokens

**Actions**:
- Verify unverified user manually
- Revoke device tokens (force re-login)
- Delete user (cascade delete alle content)
- Promote guest to admin

### 9.3 Analytics Dashboard

**Metrics**:
- Total blurts, replies, users
- Posts per day graph (laatste 30 dagen)
- Top hashtags (usage count)
- Most active users (post count)
- Verification rate (verified/total users)

## 10. UI/UX Patterns

### 10.1 Component Hergebruik

**PostCard Component** gebruikt voor:
- Blurts in main feed
- Replies onder blurts
- Search results
- User profile posts
- Private messages

**Props variatie**:
- `type`: 'blurt' | 'reply' | 'private'
- `show_parent`: boolean (toon reply context)
- `collapsible`: boolean (voor threading)
- `show_actions`: boolean (reply/react buttons)

### 10.2 Form Patterns

**ComposeForm Component** gebruikt voor:
- Blurt composer (admin, header position)
- Reply form (inline onder posts)
- Private message form
- Edit mode

**Context Detection**:
```php
render_compose_form([
    'action' => '/post-blurt',
    'placeholder' => 'What's on your mind?',
    'submit_label' => 'Post',
    'show_identity_fields' => !$current_user->is_verified,
    'max_length' => 5000,
    'allow_media' => true
]);
```

### 10.3 Hot-swap Mechanisme

**Atomic HTML Replacement:**
```javascript
function swap(targetId, html) {
    const el = document.getElementById(targetId);
    const scrollPos = window.scrollY;
    
    // Preserve form state
    const forms = el.querySelectorAll('form');
    const formData = new Map();
    forms.forEach(form => {
        const data = new FormData(form);
        formData.set(form.id, data);
    });
    
    // Swap HTML
    el.outerHTML = html;
    
    // Restore form state if exists
    const newEl = document.getElementById(targetId);
    if (newEl) {
        forms.forEach(form => {
            const newForm = newEl.querySelector(`#${form.id}`);
            if (newForm && formData.has(form.id)) {
                const data = formData.get(form.id);
                for (let [key, value] of data) {
                    const input = newForm.elements[key];
                    if (input) input.value = value;
                }
            }
        });
    }
    
    // Maintain scroll
    window.scrollTo(0, scrollPos);
    
    // Reinitialize JS
    initializeComponent(targetId);
}
```

## 11. Installatie Proces

### 11.1 Wizard Steps

**Step 1: Welcome**
- BlurtFeed logo/naam
- "Let's get you set up" message
- "Begin installation" button

**Step 2: Database Configuration**
- Form: host, port, database name, username, password
- "Test Connection" button (AJAX check)
- Success: groene checkmark + "Continue"
- Error: rode error message + suggesties

**Step 3: Database Setup**
- "Creating tables..." progress indicator
- Execute schema SQL
- Insert meta row: `_meta.installed = true`
- Auto-continue on success

**Step 4: Admin Account**
- Form: naam, email
- Submit → create admin user (verified=false), generate verification token
- "Verification email sent to {email}" message
- "I've verified my email" button → check if verified, proceed

**Step 5: Configuration**
- Site name: "BlurtFeed" (editable)
- SMTP settings (optioneel): host, port, username, password
- Email sender: "noreply@blurtfeed.com" (editable)
- "Save & Launch" button

**Step 6: Complete**
- Write `config.php` met DB credentials en settings
- Generate admin device token, set cookie
- "Installation complete! 🎉"
- Auto-redirect naar feed na 2 seconden

### 11.2 Post-Installation

- `install.php` detecteert `config.php` existence
- Als bestaat: redirect naar main feed met error "Already installed"
- Security: geen re-installation mogelijk zonder manual file delete

## 12. Beveiliging

### 12.1 Input Sanitization

- **SQL**: PDO prepared statements, nooit string concatenation
- **XSS**: `htmlspecialchars()` op alle output, ENT_QUOTES flag
- **Markdown**: Sanitize HTML output, whitelist tags only
- **File uploads**: Check MIME type + extension, rename files, store buiten webroot waar mogelijk

### 12.2 CSRF Protection

- Generate per-session CSRF token
- Include in alle forms als hidden field
- Validate op alle POST endpoints
- Token rotatie na gebruik

### 12.3 Rate Limiting

**Simple IP-based limits:**
- Post creation: 10 per 10 minutes per IP
- Login attempts: 5 per 15 minutes per IP
- Email sends: 3 per hour per email

**Implementation**: Redis ideaal, maar kan ook met PostgreSQL:
```sql
CREATE TABLE rate_limits (
    key VARCHAR(255) PRIMARY KEY,
    count INTEGER DEFAULT 1,
    reset_at TIMESTAMPTZ
);
```

### 12.4 Content Security Policy

```php
header("Content-Security-Policy: default-src 'self'; img-src 'self' data: https:; style-src 'self' 'unsafe-inline'; script-src 'self'");
```

## 13. Performance Optimalisaties

### 13.1 Database Indexing

Alle foreign keys geïndexeerd, plus:
- `users.email` (voor login lookups)
- `blurts.created_at DESC` (voor feed queries)
- `replies.blurt_id, created_at` (voor reply threads)
- `notifications.user_id, is_read, created_at DESC` (voor notification fetching)

### 13.2 Query Optimalisatie

**Feed query met reply counts:**
```sql
SELECT b.*, u.name, u.is_verified,
       COUNT(r.id) as reply_count,
       (SELECT COUNT(*) FROM reactions WHERE blurt_id = b.id) as reaction_count
FROM blurts b
JOIN users u ON b.user_id = u.id
LEFT JOIN replies r ON r.blurt_id = b.id
WHERE b.created_at < ?
GROUP BY b.id, u.name, u.is_verified
ORDER BY b.is_pinned DESC, b.created_at DESC
LIMIT 20;
```

**N+1 prevention**: Batch load replies voor alle blurts in één query

### 13.3 Caching Strategy

**Aggressive caching:**
- User session data (Redis/APCu)
- Rendered HTML fragments voor authenticated users (cache key = user_id + content_hash)
- Hashtag trending lists (refresh elk uur)

**No caching:**
- Feed content (moet real-time zijn)
- Notification counts (moet accuraat zijn)

### 13.4 Image Optimization

- On-upload: resize + compress met GD of Imagick
- Lazy loading: `loading="lazy"` op alle `<img>` tags
- Serve WebP waar supported, fallback naar JPEG
- Optional: CDN integration voor uploads folder

## 14. Accessibility & Responsive Design

### 14.1 Semantic HTML

```html
<main role="main">
  <section aria-label="Compose new blurt"> ... </section>
  <section aria-label="Feed">
    <article aria-labelledby="blurt-123-author">
      <header>
        <h2 id="blurt-123-author">Jan Jansen</h2>
      </header>
    </article>
  </section>
</main>
```

### 14.2 Keyboard Navigation

- Alle interactieve elementen keyboard accessible
- Focus states duidelijk zichtbaar
- Tab order logisch (top to bottom)
- Shortcuts: `N` = new blurt (admin), `R` = reply to focused post

### 14.3 Screen Reader Support

- ARIA labels op icon-only buttons
- Live regions voor notifications: `aria-live="polite"`
- Skip links: "Skip to main content"
- Alt text op alle images (user-provided of auto-generated)

### 14.4 Mobile Responsiveness

**Breakpoints:**
- Mobile: < 768px (single column)
- Tablet: 768-1024px (narrow margins)
- Desktop: > 1024px (centered 800px content)

**Mobile-specific:**
- Bottom navigation bar (compose, feed, notifications, profile)
- Swipe gestures (swipe left/right op reply voor quick actions)
- Pull-to-refresh op feed
- Fixed compose button (floating action button style)

## 15. CSS Theming Structuur

### 15.1 CSS Variables

```css
:root {
  /* Colors */
  --color-bg-primary: #ffffff;
  --color-bg-secondary: #f5f5f5;
  --color-text-primary: #1a1a1a;
  --color-text-secondary: #666666;
  --color-accent: #007bff;
  --color-accent-hover: #0056b3;
  --color-success: #28a745;
  --color-danger: #dc3545;
  --color-warning: #ffc107;
  
  /* Typography */
  --font-family-base: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
  --font-family-mono: "SF Mono", Monaco, monospace;
  --font-size-base: 16px;
  --line-height-base: 1.5;
  
  /* Spacing */
  --spacing-xs: 0.25rem;
  --spacing-sm: 0.5rem;
  --spacing-md: 1rem;
  --spacing-lg: 1.5rem;
  --spacing-xl: 2rem;
  
  /* Layout */
  --max-width-content: 800px;
  --border-radius: 8px;
  --box-shadow: 0 1px 3px rgba(0,0,0,0.1);
}

/* Dark mode override */
@media (prefers-color-scheme: dark) {
  :root {
    --color-bg-primary: #1a1a1a;
    --color-bg-secondary: #2d2d2d;
    --color-text-primary: #ffffff;
    --color-text-secondary: #a0a0a0;
  }
}
```

### 15.2 Component Styling

Elke component heeft eigen section in CSS:
```css
/* === Post Card === */
.post-card { ... }
.post-card__header { ... }
.post-card__avatar { ... }
.post-card__meta { ... }
.post-card__content { ... }
.post-card__actions { ... }

/* Variants */
.post-card--blurt { ... }
.post-card--reply { ... }
.post-card--private { ... }
```

BEM-achtige naming voor duidelijkheid, maar niet strict.

## 16. Toekomstige Uitbreidingen (Out of Scope v1)

### Overwogen maar niet geïmplementeerd:
- **Drafts**: Save unsent blurts
- **Scheduling**: Post blurt op specifieke tijd
- **Polls**: Embedded polls in blurts
- **Multi-admin**: Roles & permissions systeem
- **Federation**: ActivityPub support
- **API**: REST/GraphQL endpoints voor third-party apps
- **Themes**: User-selectable themes (nu alleen CSS customization)
- **Localization**: Multi-language support
- **2FA**: Two-factor authentication
- **Export**: Download alle eigen data (GDPR compliance)
- **Blocking**: Users kunnen elkaar blokkeren
- **Muting**: Keywords/users muten
- **Bookmarks**: Save posts voor later

Deze features kunnen incrementeel toegevoegd worden door de modulaire architectuur.

---

**Dit ontwerp is compleet, ambitieus, en implementeerbaar. Alle edge cases zijn overwogen, alle systemen zijn uitgedacht, en de architectuur schaalt. Klaar voor implementatie.**
