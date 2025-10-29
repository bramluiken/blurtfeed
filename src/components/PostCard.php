<?php

namespace BlurtFeed\Components;

use BlurtFeed\Core\Auth;
use BlurtFeed\Core\Security;
use BlurtFeed\Models\Reply;
use BlurtFeed\Models\Reaction;

class PostCard {
    public static function render(array $post, array $options = []): string {
        $type = $options['type'] ?? 'blurt';
        $showParent = $options['show_parent'] ?? false;
        $showActions = $options['show_actions'] ?? true;
        $collapsible = $options['collapsible'] ?? false;

        $user = Auth::user();
        $userId = Auth::userId();

        // Sanitize and format content
        $content = self::formatContent($post['content']);

        // Format timestamp
        $timestamp = self::formatTimestamp($post['created_at']);
        $editedLabel = $post['edited_at'] ? ' <span class="edited-label">(edited)</span>' : '';

        // Author badge
        $verifiedBadge = $post['author_verified'] ? '<span class="badge badge-verified">Verified</span>' : '<span class="badge badge-unverified">Unverified</span>';
        $adminBadge = ($post['author_admin'] ?? false) ? '<span class="badge badge-admin">Admin</span>' : '';

        // Media
        $mediaHtml = '';
        if (!empty($post['media_urls'])) {
            $mediaUrls = is_array($post['media_urls']) ? $post['media_urls'] : json_decode($post['media_urls'], true);
            if ($mediaUrls) {
                $mediaHtml = '<div class="post-media">';
                foreach ($mediaUrls as $url) {
                    $mediaHtml .= '<img src="' . htmlspecialchars($url) . '" alt="Media" loading="lazy">';
                }
                $mediaHtml .= '</div>';
            }
        }

        // Reactions
        $reactionCount = $post['reaction_count'] ?? 0;
        $hasReacted = false;
        if ($userId) {
            if ($type === 'blurt') {
                $hasReacted = Reaction::hasUserReacted($userId, $post['id'], null);
            } else {
                $hasReacted = Reaction::hasUserReacted($userId, null, $post['id']);
            }
        }
        $heartClass = $hasReacted ? 'reacted' : '';
        $reactionHtml = '<span class="reaction-count ' . $heartClass . '" data-id="' . Security::escapeAttribute($post['id']) . '" data-type="' . Security::escapeAttribute($type) . '">❤️ ' . $reactionCount . '</span>';

        // Actions
        $actionsHtml = '';
        if ($showActions) {
            $canEdit = false;
            if ($userId) {
                if ($type === 'blurt') {
                    $canEdit = \BlurtFeed\Models\Blurt::canEdit($post['id'], $userId);
                } else {
                    $canEdit = Reply::canEdit($post['id'], $userId);
                }
            }

            $editButton = $canEdit ? '<button class="btn-edit" data-id="' . Security::escapeAttribute($post['id']) . '" data-type="' . Security::escapeAttribute($type) . '">Edit</button>' : '';
            $deleteButton = (Auth::isAdmin() || ($userId && $post['user_id'] == $userId)) ? '<button class="btn-delete" data-id="' . Security::escapeAttribute($post['id']) . '" data-type="' . Security::escapeAttribute($type) . '">Delete</button>' : '';

            // Reply button shows count
            $replyButton = '';
            if ($type === 'blurt') {
                $replyCount = $post['reply_count'] ?? 0;
                $replyText = $replyCount === 1 ? '1 reply' : $replyCount . ' replies';
                $replyButton = '<button class="btn-reply" data-id="' . Security::escapeAttribute($post['id']) . '">' . $replyText . '</button>';
            }

            $pinButton = '';

            if (Auth::isAdmin() && $type === 'blurt') {
                $pinLabel = ($post['is_pinned'] ?? false) ? 'Unpin' : 'Pin';
                $pinButton = '<button class="btn-pin" data-id="' . Security::escapeAttribute($post['id']) . '">' . $pinLabel . '</button>';
            }

            $actionsHtml = '<div class="post-actions">' . $reactionHtml . $replyButton . $editButton . $deleteButton . $pinButton . '</div>';
        }

        $postId = Security::escapeAttribute($type . '-' . $post['id']);
        $postIdData = Security::escapeAttribute($post['id']);
        $authorName = Security::escapeHtml($post['author_name']);

        return <<<HTML
<article class="post-card post-card--{$type}" id="{$postId}" data-id="{$postIdData}">
    <div class="post-card__header">
        <div class="post-card__meta">
            <span class="author-name">{$authorName}</span>
            {$verifiedBadge}
            {$adminBadge}
            <span class="timestamp">{$timestamp}{$editedLabel}</span>
        </div>
    </div>
    <div class="post-card__content">
        {$content}
        {$mediaHtml}
    </div>
    {$actionsHtml}
</article>
HTML;
    }

    private static function formatContent(string $content): string {
        // Escape HTML first
        $content = Security::escapeHtml($content);

        // Convert markdown-style formatting
        // Bold
        $content = preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', $content);
        $content = preg_replace('/__(.+?)__/', '<strong>$1</strong>', $content);

        // Italic
        $content = preg_replace('/\*(.+?)\*/', '<em>$1</em>', $content);
        $content = preg_replace('/_(.+?)_/', '<em>$1</em>', $content);

        // Code
        $content = preg_replace('/`(.+?)`/', '<code>$1</code>', $content);

        // Links (basic URL detection)
        $content = preg_replace(
            '/(https?:\/\/[^\s]+)/',
            '<a href="$1" target="_blank" rel="nofollow noopener">$1</a>',
            $content
        );

        // Hashtags
        $content = preg_replace(
            '/#(\w+)/',
            '<a href="/?hashtag=$1" class="hashtag">#$1</a>',
            $content
        );

        // Mentions
        $content = preg_replace(
            '/@(\w+)/',
            '<a href="/?user=$1" class="mention">@$1</a>',
            $content
        );

        // Line breaks
        $content = nl2br($content);

        return $content;
    }

    private static function formatTimestamp(string $timestamp): string {
        $time = strtotime($timestamp);
        $diff = time() - $time;

        if ($diff < 60) {
            return 'just now';
        } elseif ($diff < 3600) {
            $mins = floor($diff / 60);
            return $mins . ' minute' . ($mins > 1 ? 's' : '') . ' ago';
        } elseif ($diff < 86400) {
            $hours = floor($diff / 3600);
            return $hours . ' hour' . ($hours > 1 ? 's' : '') . ' ago';
        } elseif ($diff < 604800) {
            $days = floor($diff / 86400);
            return $days . ' day' . ($days > 1 ? 's' : '') . ' ago';
        } else {
            return date('M j, Y', $time);
        }
    }
}
