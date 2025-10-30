<?php

namespace BlurtFeed\Components;

use BlurtFeed\Models\Blurt;
use BlurtFeed\Models\Reply;
use BlurtFeed\Core\Auth;
use BlurtFeed\Core\Security;
use function BlurtFeed\Core\__;

class Feed {
    public static function render(array $blurts, array $options = []): string {
        $showReplies = $options['show_replies'] ?? true;
        $showComposeForm = $options['show_compose_form'] ?? Auth::isAdmin();

        $html = '<div class="feed">';

        // Show compose form for admins
        if ($showComposeForm && Auth::isAdmin()) {
            $html .= '<div class="compose-section">';
            $html .= '<h3>' . __('ui.new_blurt') . '</h3>';
            $html .= ComposeForm::render([
                'action' => '/api/blurt/create',
                'placeholder' => __('ui.placeholder_blurt'),
                'submit_label' => __('ui.post_blurt'),
                'show_identity_fields' => false,
                'max_length' => 5000
            ]);
            $html .= '</div>';
        }

        $html .= '<div class="feed-posts">';

        foreach ($blurts as $blurt) {
            // Blurt card (standalone card)
            $html .= '<div class="blurt-card">';
            $html .= PostCard::render($blurt, ['type' => 'blurt']);
            $html .= '</div>';

            if ($showReplies) {
                // Replies section - contains both replies AND reply form (hidden by default)
                $replies = Reply::getByBlurtId($blurt['id'], 3);

                $html .= '<div class="replies-section hidden" id="replies-section-' . $blurt['id'] . '">';

                // Replies container
                if (!empty($replies)) {
                    $html .= '<div class="replies-container">';

                    foreach ($replies as $reply) {
                        $html .= '<div class="reply-card">';
                        $html .= PostCard::render($reply, ['type' => 'reply']);
                        $html .= '</div>';
                    }

                    if ($blurt['reply_count'] > 3) {
                        $remaining = $blurt['reply_count'] - 3;
                        $showMoreText = __('ui.show_more_replies', ['count' => $remaining]);
                        $html .= '<button class="btn-show-more" data-blurt-id="' . $blurt['id'] . '">' . $showMoreText . '</button>';
                    }

                    $html .= '</div>';
                }

                // Reply form card
                $html .= '<div class="reply-form-card">';
                $html .= ComposeForm::render([
                    'action' => '/api/reply/create',
                    'placeholder' => __('ui.placeholder_reply'),
                    'submit_label' => __('ui.reply'),
                    'show_identity_fields' => !Auth::isAuthenticated(),
                    'max_length' => 2000,
                    'blurt_id' => $blurt['id']
                ]);
                $html .= '</div>';

                $html .= '</div>'; // replies-section
            }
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
        $html .= '<h2 class="section-header">' . __('hashtag.title_prefix') . Security::escapeHtml($hashtag) . '</h2>';

        $html .= '<div class="feed-posts">';
        foreach ($posts as $post) {
            $type = $post['post_type'];
            $cardClass = $type === 'blurt' ? 'blurt-card' : 'reply-card';
            $html .= '<div class="' . $cardClass . '">';
            $html .= PostCard::render($post, ['type' => $type]);
            $html .= '</div>';
        }
        $html .= '</div>';

        $html .= '</div>';

        return $html;
    }
}
