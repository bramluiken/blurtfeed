<?php

namespace BlurtFeed\Components;

use BlurtFeed\Core\Auth;
use BlurtFeed\Core\Security;
use BlurtFeed\Models\Reply;
use BlurtFeed\Models\Reaction;
use function BlurtFeed\Core\__;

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
        $editedLabel = $post['edited_at'] ? ' <span class="edited-label">' . __('ui.badge_edited') . '</span>' : '';

        // Author badge
        $verifiedBadge = $post['author_verified'] ? '<span class="badge badge-verified">' . __('ui.badge_verified') . '</span>' : '<span class="badge badge-unverified">' . __('ui.badge_unverified') . '</span>';
        $adminBadge = ($post['author_admin'] ?? false) ? '<span class="badge badge-admin">' . __('ui.badge_admin') . '</span>' : '';

        // Media
        $mediaHtml = '';
        if (!empty($post['media_urls'])) {
            $mediaUrls = is_array($post['media_urls']) ? $post['media_urls'] : json_decode($post['media_urls'], true);
            if ($mediaUrls) {
                $mediaHtml = '<div class="post-media">';
                foreach ($mediaUrls as $url) {
                    $mediaHtml .= '<img src="' . Security::escapeAttribute($url) . '" alt="Media" loading="lazy">';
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
        $heartEmoji = __('emoji.heart');
        $reactionHtml = '<span class="reaction-count ' . $heartClass . '" data-id="' . Security::escapeAttribute($post['id']) . '" data-type="' . Security::escapeAttribute($type) . '">' . $heartEmoji . ' ' . $reactionCount . '</span>';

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

            $editButton = $canEdit ? '<button class="btn-edit" data-id="' . Security::escapeAttribute($post['id']) . '" data-type="' . Security::escapeAttribute($type) . '">' . __('ui.edit') . '</button>' : '';
            $deleteButton = (Auth::isAdmin() || ($userId && $post['user_id'] == $userId)) ? '<button class="btn-delete" data-id="' . Security::escapeAttribute($post['id']) . '" data-type="' . Security::escapeAttribute($type) . '">' . __('ui.delete') . '</button>' : '';

            // Reply button shows count
            $replyButton = '';
            if ($type === 'blurt') {
                $replyCount = $post['reply_count'] ?? 0;
                $replyText = $replyCount === 1 ? __('ui.reply_single') : __('ui.reply_plural', ['count' => $replyCount]);
                $replyButton = '<button class="btn-reply" data-id="' . Security::escapeAttribute($post['id']) . '">' . $replyText . '</button>';
            }

            $pinButton = '';

            if (Auth::isAdmin() && $type === 'blurt') {
                $pinLabel = ($post['is_pinned'] ?? false) ? __('ui.unpin') : __('ui.pin');
                $pinButton = '<button class="btn-pin" data-id="' . Security::escapeAttribute($post['id']) . '">' . $pinLabel . '</button>';
            }

            $actionsHtml = '<div class="post-actions">' . $reactionHtml . $replyButton . $editButton . $deleteButton . $pinButton . '</div>';
        }

        $postId = Security::escapeAttribute($type . '-' . $post['id']);
        $postIdData = Security::escapeAttribute($post['id']);
        $authorName = Security::escapeHtml($post['author_name']);

        $rawContent = Security::escapeAttribute($post['content']);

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
    <div class="post-card__content" data-raw-content="{$rawContent}">
        {$content}
        {$mediaHtml}
    </div>
    {$actionsHtml}
</article>
HTML;
    }

    private static function formatContent(string $content): string {
        // Step 1: Replace markdown patterns with unique placeholders BEFORE escaping
        // This allows us to process markdown on raw content, then escape safely

        $placeholders = [];
        $counter = 0;

        // Bold: **text** or __text__
        $content = preg_replace_callback('/\*\*(.+?)\*\*/s', function($matches) use (&$placeholders, &$counter) {
            $id = '___PLACEHOLDER_' . ($counter++) . '___';
            $placeholders[$id] = ['tag' => 'strong', 'content' => $matches[1]];
            return $id;
        }, $content);

        $content = preg_replace_callback('/__(.+?)__/s', function($matches) use (&$placeholders, &$counter) {
            $id = '___PLACEHOLDER_' . ($counter++) . '___';
            $placeholders[$id] = ['tag' => 'strong', 'content' => $matches[1]];
            return $id;
        }, $content);

        // Italic: *text* or _text_ (but not if surrounded by word chars to avoid conflicts)
        $content = preg_replace_callback('/(?<!\w)\*(.+?)\*(?!\w)/s', function($matches) use (&$placeholders, &$counter) {
            $id = '___PLACEHOLDER_' . ($counter++) . '___';
            $placeholders[$id] = ['tag' => 'em', 'content' => $matches[1]];
            return $id;
        }, $content);

        $content = preg_replace_callback('/(?<!\w)_(.+?)_(?!\w)/s', function($matches) use (&$placeholders, &$counter) {
            $id = '___PLACEHOLDER_' . ($counter++) . '___';
            $placeholders[$id] = ['tag' => 'em', 'content' => $matches[1]];
            return $id;
        }, $content);

        // Code: `text`
        $content = preg_replace_callback('/`(.+?)`/s', function($matches) use (&$placeholders, &$counter) {
            $id = '___PLACEHOLDER_' . ($counter++) . '___';
            $placeholders[$id] = ['tag' => 'code', 'content' => $matches[1]];
            return $id;
        }, $content);

        // Step 2: Escape ALL HTML in the content (including inside placeholders)
        $content = Security::escapeHtml($content);

        // Step 3: Replace placeholders with properly formatted HTML
        // The content inside tags is now escaped, but the tags themselves are safe HTML
        foreach ($placeholders as $id => $data) {
            $tag = $data['tag'];
            $inner = Security::escapeHtml($data['content']);
            $escapedId = Security::escapeHtml($id);
            $content = str_replace($escapedId, "<{$tag}>{$inner}</{$tag}>", $content);
        }

        // Step 4: Process links (on escaped content - safe)
        $content = preg_replace(
            '/(https?:\/\/[^\s<]+)/',
            '<a href="$1" target="_blank" rel="nofollow noopener">$1</a>',
            $content
        );

        // Step 5: Process hashtags (on escaped content - safe)
        $content = preg_replace(
            '/#(\w+)/',
            '<a href="/?hashtag=$1" class="hashtag">#$1</a>',
            $content
        );

        // Step 6: Process mentions (on escaped content - safe)
        $content = preg_replace(
            '/@(\w+)/',
            '<a href="/?user=$1" class="mention">@$1</a>',
            $content
        );

        // Step 7: Convert line breaks
        $content = nl2br($content);

        return $content;
    }

    private static function formatTimestamp(string $timestamp): string {
        $time = strtotime($timestamp);
        $diff = time() - $time;

        if ($diff < 60) {
            return __('time.just_now');
        } elseif ($diff < 3600) {
            $mins = floor($diff / 60);
            return $mins === 1 ? __('time.minute_ago', ['count' => $mins]) : __('time.minutes_ago', ['count' => $mins]);
        } elseif ($diff < 86400) {
            $hours = floor($diff / 3600);
            return $hours === 1 ? __('time.hour_ago', ['count' => $hours]) : __('time.hours_ago', ['count' => $hours]);
        } elseif ($diff < 604800) {
            $days = floor($diff / 86400);
            return $days === 1 ? __('time.day_ago', ['count' => $days]) : __('time.days_ago', ['count' => $days]);
        } else {
            return date('M j, Y', $time);
        }
    }
}
