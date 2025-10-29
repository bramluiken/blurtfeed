<?php

namespace BlurtFeed\Components;

use BlurtFeed\Models\Blurt;
use BlurtFeed\Models\Reply;
use BlurtFeed\Core\Auth;

class Feed {
    public static function render(array $blurts, array $options = []): string {
        $showReplies = $options['show_replies'] ?? true;
        $showComposeForm = $options['show_compose_form'] ?? Auth::isAdmin();

        $html = '<div class="feed">';

        // Show compose form for admins
        if ($showComposeForm && Auth::isAdmin()) {
            $html .= '<div class="compose-section">';
            $html .= '<h2>New Blurt</h2>';
            $html .= ComposeForm::render([
                'action' => '/api/blurt/create',
                'placeholder' => "What's on your mind?",
                'submit_label' => 'Post Blurt',
                'show_identity_fields' => false,
                'max_length' => 5000
            ]);
            $html .= '</div>';
        }

        $html .= '<div class="feed-posts">';

        foreach ($blurts as $blurt) {
            $html .= '<div class="feed-item">';
            $html .= PostCard::render($blurt, ['type' => 'blurt']);

            if ($showReplies) {
                $replies = Reply::getByBlurtId($blurt['id'], 3);

                if (!empty($replies)) {
                    $html .= '<div class="replies" id="replies-' . $blurt['id'] . '">';

                    foreach ($replies as $reply) {
                        $html .= '<div class="reply-item">';
                        $html .= PostCard::render($reply, ['type' => 'reply']);
                        $html .= '</div>';
                    }

                    if ($blurt['reply_count'] > 3) {
                        $remaining = $blurt['reply_count'] - 3;
                        $html .= '<button class="btn-show-more" data-blurt-id="' . $blurt['id'] . '">Show ' . $remaining . ' more replies</button>';
                    }

                    $html .= '</div>';
                }

                // Reply form
                $html .= '<div class="reply-form-container" id="reply-form-' . $blurt['id'] . '" style="display:none;">';
                $html .= ComposeForm::render([
                    'action' => '/api/reply/create',
                    'placeholder' => 'Write a reply...',
                    'submit_label' => 'Reply',
                    'show_identity_fields' => !Auth::isVerified(),
                    'max_length' => 2000,
                    'blurt_id' => $blurt['id']
                ]);
                $html .= '</div>';
            }

            $html .= '</div>';
        }

        $html .= '</div>'; // feed-posts
        $html .= '</div>'; // feed

        return $html;
    }

    public static function renderHashtagFeed(string $hashtag, int $limit = 20): string {
        // Get posts with this hashtag
        $posts = \BlurtFeed\Core\Database::fetchAll(
            'SELECT DISTINCT b.*, u.name as author_name, u.is_verified as author_verified, u.is_admin as author_admin, u.avatar_url as author_avatar,
                    (SELECT COUNT(*) FROM replies WHERE blurt_id = b.id) as reply_count,
                    (SELECT COUNT(*) FROM reactions WHERE blurt_id = b.id) as reaction_count,
                    \'blurt\' as post_type
             FROM blurts b
             JOIN users u ON u.id = b.user_id
             JOIN post_hashtags ph ON ph.blurt_id = b.id
             JOIN hashtags h ON h.id = ph.hashtag_id
             WHERE h.tag = ?
             UNION
             SELECT DISTINCT r.id, r.user_id, r.content, r.media_urls, false as is_pinned, r.edited_at, r.created_at,
                    u.name as author_name, u.is_verified as author_verified, u.is_admin as author_admin, u.avatar_url as author_avatar,
                    0 as reply_count,
                    (SELECT COUNT(*) FROM reactions WHERE reply_id = r.id) as reaction_count,
                    \'reply\' as post_type
             FROM replies r
             JOIN users u ON u.id = r.user_id
             JOIN post_hashtags ph ON ph.reply_id = r.id
             JOIN hashtags h ON h.id = ph.hashtag_id
             WHERE h.tag = ? AND r.is_private = false
             ORDER BY created_at DESC
             LIMIT ?',
            [$hashtag, $hashtag, $limit]
        );

        $html = '<div class="hashtag-feed">';
        $html .= '<h2>#' . htmlspecialchars($hashtag) . '</h2>';

        foreach ($posts as $post) {
            $type = $post['post_type'];
            $html .= PostCard::render($post, ['type' => $type]);
        }

        $html .= '</div>';

        return $html;
    }
}
