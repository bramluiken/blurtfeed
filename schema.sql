-- BlurtFeed Database Schema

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

-- Device tokens: 1-year authentication
CREATE TABLE device_tokens (
    token VARCHAR(64) PRIMARY KEY,
    user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    user_agent TEXT,
    last_used_at TIMESTAMPTZ DEFAULT NOW(),
    created_at TIMESTAMPTZ DEFAULT NOW()
);

CREATE INDEX idx_device_tokens_user ON device_tokens(user_id);
CREATE INDEX idx_device_tokens_cleanup ON device_tokens(last_used_at);

-- Email auth tokens: unified verification and magic link tokens (24h expiry)
CREATE TABLE email_auth_tokens (
    token VARCHAR(64) PRIMARY KEY,
    user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    expires_at TIMESTAMPTZ NOT NULL,
    created_at TIMESTAMPTZ DEFAULT NOW()
);

CREATE INDEX idx_email_auth_tokens_expires ON email_auth_tokens(expires_at);

-- Blurts: main posts (admin only)
CREATE TABLE blurts (
    id SERIAL PRIMARY KEY,
    user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    content TEXT NOT NULL,
    media_urls TEXT[], -- Array of uploaded media paths
    is_pinned BOOLEAN DEFAULT FALSE,
    pending BOOLEAN DEFAULT FALSE, -- Post pending verification
    edited_at TIMESTAMPTZ,
    created_at TIMESTAMPTZ DEFAULT NOW()
);

CREATE INDEX idx_blurts_created ON blurts(created_at DESC);
CREATE INDEX idx_blurts_pinned ON blurts(is_pinned, created_at DESC);
CREATE INDEX idx_blurts_pending ON blurts(pending, user_id) WHERE pending = TRUE;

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
    pending BOOLEAN DEFAULT FALSE, -- Post pending verification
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
CREATE INDEX idx_replies_pending ON replies(pending, user_id) WHERE pending = TRUE;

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

-- Rate limiting table
CREATE TABLE rate_limits (
    key VARCHAR(255) PRIMARY KEY,
    count INTEGER DEFAULT 1,
    reset_at TIMESTAMPTZ
);
