-- ============================================================================
-- BlurtFeed Database Schema
-- PostgreSQL 12+
-- Low-friction guest microblogging platform
-- ============================================================================

-- ============================================================================
-- SYSTEM TABLES
-- ============================================================================

-- Installation metadata
CREATE TABLE _meta (
    key VARCHAR(255) PRIMARY KEY,
    value TEXT NOT NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

COMMENT ON TABLE _meta IS 'System metadata for installation state and configuration';

-- ============================================================================
-- USER & AUTHENTICATION
-- ============================================================================

-- Core user accounts (admins and guests)
CREATE TABLE users (
    id SERIAL PRIMARY KEY,
    name VARCHAR(255) NOT NULL CHECK (LENGTH(TRIM(name)) > 0),
    email VARCHAR(255) NOT NULL UNIQUE CHECK (email ~* '^[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}$'),
    is_admin BOOLEAN NOT NULL DEFAULT FALSE,
    is_verified BOOLEAN NOT NULL DEFAULT FALSE,
    verification_token VARCHAR(64) UNIQUE,
    avatar_url TEXT,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    last_seen_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE INDEX idx_users_email ON users(email);
CREATE INDEX idx_users_verified ON users(is_verified) WHERE is_verified = TRUE;
CREATE INDEX idx_users_admin ON users(is_admin) WHERE is_admin = TRUE;
CREATE INDEX idx_users_created ON users(created_at DESC);

COMMENT ON TABLE users IS 'User accounts for admins and verified guests';
COMMENT ON COLUMN users.verification_token IS 'Legacy token stored in users table for backward compatibility';
COMMENT ON COLUMN users.last_seen_at IS 'Updated on each authenticated request (throttled to 60s)';

-- Device tokens for passwordless authentication (1-year lifetime)
CREATE TABLE device_tokens (
    token VARCHAR(64) PRIMARY KEY,
    user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    user_agent TEXT,
    last_used_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE INDEX idx_device_tokens_user ON device_tokens(user_id);
CREATE INDEX idx_device_tokens_last_used ON device_tokens(last_used_at);
CREATE INDEX idx_device_tokens_cleanup ON device_tokens(last_used_at) WHERE last_used_at < NOW() - INTERVAL '2 years';

COMMENT ON TABLE device_tokens IS 'Long-lived authentication tokens (1 year) stored as HttpOnly cookies';
COMMENT ON COLUMN device_tokens.last_used_at IS 'Updated on each use (throttled to 60s window)';

-- Email authentication tokens (24-hour lifetime)
-- Unified system for verification and magic links
CREATE TABLE email_auth_tokens (
    token VARCHAR(64) PRIMARY KEY,
    user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    expires_at TIMESTAMPTZ NOT NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),

    CHECK (expires_at > created_at)
);

CREATE INDEX idx_email_auth_tokens_expires ON email_auth_tokens(expires_at);
CREATE INDEX idx_email_auth_tokens_user ON email_auth_tokens(user_id);

COMMENT ON TABLE email_auth_tokens IS 'Short-lived tokens for email verification and cross-device login (24h)';

-- ============================================================================
-- CONTENT TABLES
-- ============================================================================

-- Main posts (blurts) - admin only
CREATE TABLE blurts (
    id SERIAL PRIMARY KEY,
    user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    content TEXT NOT NULL CHECK (LENGTH(TRIM(content)) > 0 AND LENGTH(content) <= 5000),
    media_urls TEXT[] NOT NULL DEFAULT '{}',
    is_pinned BOOLEAN NOT NULL DEFAULT FALSE,
    pending BOOLEAN NOT NULL DEFAULT FALSE,
    edited_at TIMESTAMPTZ,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),

    CHECK (edited_at IS NULL OR edited_at >= created_at)
);

CREATE INDEX idx_blurts_user ON blurts(user_id, created_at DESC);
CREATE INDEX idx_blurts_created ON blurts(created_at DESC);
CREATE INDEX idx_blurts_feed ON blurts(is_pinned DESC, created_at DESC) WHERE pending = FALSE;
CREATE INDEX idx_blurts_pending ON blurts(user_id, created_at DESC) WHERE pending = TRUE;

COMMENT ON TABLE blurts IS 'Main posts created by admins';
COMMENT ON COLUMN blurts.pending IS 'Posts pending email verification (guest flow)';
COMMENT ON COLUMN blurts.is_pinned IS 'Pinned posts appear at top of feed';
COMMENT ON COLUMN blurts.media_urls IS 'Array of uploaded media file paths';

-- Blurt edit history (immutable audit log)
CREATE TABLE blurt_edits (
    id SERIAL PRIMARY KEY,
    blurt_id INTEGER NOT NULL REFERENCES blurts(id) ON DELETE CASCADE,
    previous_content TEXT NOT NULL,
    edited_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE INDEX idx_blurt_edits_blurt ON blurt_edits(blurt_id, edited_at DESC);

COMMENT ON TABLE blurt_edits IS 'Immutable audit log of blurt edits';

-- Replies (can be public, threaded, or private messages)
CREATE TABLE replies (
    id SERIAL PRIMARY KEY,
    user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    blurt_id INTEGER REFERENCES blurts(id) ON DELETE CASCADE,
    parent_reply_id INTEGER REFERENCES replies(id) ON DELETE CASCADE,
    content TEXT NOT NULL CHECK (LENGTH(TRIM(content)) > 0 AND LENGTH(content) <= 5000),
    media_urls TEXT[] NOT NULL DEFAULT '{}',
    is_private BOOLEAN NOT NULL DEFAULT FALSE,
    pending BOOLEAN NOT NULL DEFAULT FALSE,
    edited_at TIMESTAMPTZ,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),

    -- Ensure valid reply target
    CONSTRAINT reply_target_valid CHECK (
        (blurt_id IS NOT NULL AND parent_reply_id IS NULL AND is_private = FALSE) OR
        (blurt_id IS NULL AND parent_reply_id IS NOT NULL AND is_private = FALSE) OR
        (blurt_id IS NULL AND parent_reply_id IS NULL AND is_private = TRUE)
    ),
    CHECK (edited_at IS NULL OR edited_at >= created_at)
);

CREATE INDEX idx_replies_blurt ON replies(blurt_id, created_at ASC) WHERE pending = FALSE;
CREATE INDEX idx_replies_parent ON replies(parent_reply_id, created_at ASC) WHERE pending = FALSE;
CREATE INDEX idx_replies_user ON replies(user_id, created_at DESC);
CREATE INDEX idx_replies_private ON replies(user_id, created_at DESC) WHERE is_private = TRUE AND pending = FALSE;
CREATE INDEX idx_replies_pending ON replies(user_id, created_at DESC) WHERE pending = TRUE;

COMMENT ON TABLE replies IS 'Replies to blurts, nested replies, or private messages to admins';
COMMENT ON COLUMN replies.is_private IS 'Private messages sent to admins';
COMMENT ON COLUMN replies.pending IS 'Replies pending email verification';

-- Reply edit history (immutable audit log)
CREATE TABLE reply_edits (
    id SERIAL PRIMARY KEY,
    reply_id INTEGER NOT NULL REFERENCES replies(id) ON DELETE CASCADE,
    previous_content TEXT NOT NULL,
    edited_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE INDEX idx_reply_edits_reply ON reply_edits(reply_id, edited_at DESC);

COMMENT ON TABLE reply_edits IS 'Immutable audit log of reply edits';

-- ============================================================================
-- ENGAGEMENT & DISCOVERY
-- ============================================================================

-- User reactions (hearts/likes)
CREATE TABLE reactions (
    id SERIAL PRIMARY KEY,
    user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    blurt_id INTEGER REFERENCES blurts(id) ON DELETE CASCADE,
    reply_id INTEGER REFERENCES replies(id) ON DELETE CASCADE,
    reaction_type VARCHAR(20) NOT NULL DEFAULT 'heart',
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),

    -- One reaction per user per post
    CONSTRAINT reaction_user_blurt_unique UNIQUE(user_id, blurt_id),
    CONSTRAINT reaction_user_reply_unique UNIQUE(user_id, reply_id),

    -- Must react to exactly one thing
    CONSTRAINT reaction_target_valid CHECK (
        (blurt_id IS NOT NULL AND reply_id IS NULL) OR
        (blurt_id IS NULL AND reply_id IS NOT NULL)
    )
);

CREATE INDEX idx_reactions_blurt ON reactions(blurt_id, created_at DESC);
CREATE INDEX idx_reactions_reply ON reactions(reply_id, created_at DESC);
CREATE INDEX idx_reactions_user ON reactions(user_id, created_at DESC);

COMMENT ON TABLE reactions IS 'User reactions to blurts and replies';

-- Hashtags
CREATE TABLE hashtags (
    id SERIAL PRIMARY KEY,
    tag VARCHAR(100) NOT NULL UNIQUE CHECK (tag = LOWER(tag) AND tag ~ '^[a-z0-9_]+$'),
    usage_count INTEGER NOT NULL DEFAULT 1 CHECK (usage_count >= 0),
    last_used_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE INDEX idx_hashtags_tag ON hashtags(tag);
CREATE INDEX idx_hashtags_trending ON hashtags(usage_count DESC, last_used_at DESC);

COMMENT ON TABLE hashtags IS 'Hashtag catalog with usage statistics';
COMMENT ON COLUMN hashtags.tag IS 'Lowercase alphanumeric hashtag without # symbol';

-- Hashtag-to-post relationships
CREATE TABLE post_hashtags (
    id SERIAL PRIMARY KEY,
    hashtag_id INTEGER NOT NULL REFERENCES hashtags(id) ON DELETE CASCADE,
    blurt_id INTEGER REFERENCES blurts(id) ON DELETE CASCADE,
    reply_id INTEGER REFERENCES replies(id) ON DELETE CASCADE,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),

    -- One hashtag per post (no duplicates)
    CONSTRAINT post_hashtag_blurt_unique UNIQUE(hashtag_id, blurt_id),
    CONSTRAINT post_hashtag_reply_unique UNIQUE(hashtag_id, reply_id),

    -- Must link to exactly one post
    CONSTRAINT post_hashtag_target_valid CHECK (
        (blurt_id IS NOT NULL AND reply_id IS NULL) OR
        (blurt_id IS NULL AND reply_id IS NOT NULL)
    )
);

CREATE INDEX idx_post_hashtags_tag ON post_hashtags(hashtag_id, created_at DESC);
CREATE INDEX idx_post_hashtags_blurt ON post_hashtags(blurt_id);
CREATE INDEX idx_post_hashtags_reply ON post_hashtags(reply_id);

COMMENT ON TABLE post_hashtags IS 'Junction table linking hashtags to posts';

-- User mentions (@username)
CREATE TABLE mentions (
    id SERIAL PRIMARY KEY,
    user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    blurt_id INTEGER REFERENCES blurts(id) ON DELETE CASCADE,
    reply_id INTEGER REFERENCES replies(id) ON DELETE CASCADE,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),

    -- One mention per user per post
    CONSTRAINT mention_user_blurt_unique UNIQUE(user_id, blurt_id),
    CONSTRAINT mention_user_reply_unique UNIQUE(user_id, reply_id),

    -- Must mention in exactly one post
    CONSTRAINT mention_target_valid CHECK (
        (blurt_id IS NOT NULL AND reply_id IS NULL) OR
        (blurt_id IS NULL AND reply_id IS NOT NULL)
    )
);

CREATE INDEX idx_mentions_user ON mentions(user_id, created_at DESC);
CREATE INDEX idx_mentions_blurt ON mentions(blurt_id);
CREATE INDEX idx_mentions_reply ON mentions(reply_id);

COMMENT ON TABLE mentions IS 'User @mentions in posts';

-- ============================================================================
-- NOTIFICATIONS
-- ============================================================================

-- User notifications
CREATE TABLE notifications (
    id SERIAL PRIMARY KEY,
    user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    type VARCHAR(50) NOT NULL CHECK (type IN ('reply', 'mention', 'reaction', 'private_message')),
    reference_id INTEGER NOT NULL CHECK (reference_id > 0),
    reference_type VARCHAR(50) NOT NULL CHECK (reference_type IN ('blurt', 'reply')),
    from_user_id INTEGER REFERENCES users(id) ON DELETE SET NULL,
    is_read BOOLEAN NOT NULL DEFAULT FALSE,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE INDEX idx_notifications_user_unread ON notifications(user_id, created_at DESC) WHERE is_read = FALSE;
CREATE INDEX idx_notifications_user_all ON notifications(user_id, created_at DESC);

COMMENT ON TABLE notifications IS 'In-app notification system';
COMMENT ON COLUMN notifications.reference_id IS 'ID of the blurt or reply that triggered notification';

-- ============================================================================
-- RATE LIMITING & SECURITY
-- ============================================================================

-- Rate limiting storage
CREATE TABLE rate_limits (
    key VARCHAR(255) PRIMARY KEY CHECK (LENGTH(key) > 0),
    count INTEGER NOT NULL DEFAULT 1 CHECK (count >= 0),
    reset_at TIMESTAMPTZ NOT NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),

    CHECK (reset_at > created_at)
);

CREATE INDEX idx_rate_limits_reset ON rate_limits(reset_at);

COMMENT ON TABLE rate_limits IS 'Rate limiting counters with automatic expiration';
COMMENT ON COLUMN rate_limits.key IS 'Format: action_identifier (e.g., post_user123, registration_192.168.1.1)';

-- ============================================================================
-- VIEWS (Optional - for convenience)
-- ============================================================================

-- Active users view
CREATE VIEW active_users AS
SELECT
    id,
    name,
    email,
    is_admin,
    is_verified,
    last_seen_at,
    created_at
FROM users
WHERE last_seen_at > NOW() - INTERVAL '30 days'
ORDER BY last_seen_at DESC;

COMMENT ON VIEW active_users IS 'Users active in the last 30 days';

-- Trending hashtags view
CREATE VIEW trending_hashtags AS
SELECT
    tag,
    usage_count,
    last_used_at
FROM hashtags
WHERE last_used_at > NOW() - INTERVAL '7 days'
ORDER BY usage_count DESC
LIMIT 50;

COMMENT ON VIEW trending_hashtags IS 'Top 50 hashtags used in the last 7 days';

-- ============================================================================
-- TRIGGERS (Optional - for automatic maintenance)
-- ============================================================================

-- Function to update updated_at timestamp
CREATE OR REPLACE FUNCTION update_updated_at()
RETURNS TRIGGER AS $$
BEGIN
    NEW.updated_at = NOW();
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

-- Apply updated_at trigger to _meta
CREATE TRIGGER _meta_updated_at
    BEFORE UPDATE ON _meta
    FOR EACH ROW
    EXECUTE FUNCTION update_updated_at();

COMMENT ON FUNCTION update_updated_at() IS 'Automatically updates updated_at column on row modification';
