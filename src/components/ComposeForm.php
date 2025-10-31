<?php

namespace BlurtFeed\Components;

use BlurtFeed\Core\Auth;
use function BlurtFeed\Core\__;

class ComposeForm {
    public static function render(array $options = []): string {
        $action = $options['action'] ?? '/api/post';
        $placeholder = $options['placeholder'] ?? __('ui.placeholder_blurt');
        $submitLabel = $options['submit_label'] ?? __('ui.post');
        $showIdentityFields = $options['show_identity_fields'] ?? !Auth::isAuthenticated();
        $maxLength = $options['max_length'] ?? 5000;
        $allowMedia = $options['allow_media'] ?? false;
        $blurtId = $options['blurt_id'] ?? null;
        $parentReplyId = $options['parent_reply_id'] ?? null;
        $isPrivate = $options['is_private'] ?? false;
        $defaultContent = $options['default_content'] ?? '';

        $user = Auth::user();
        $csrfToken = Auth::getCsrfToken();

        $identityFieldsHtml = '';
        if ($showIdentityFields) {
            $nameLabel = __('ui.label_name');
            $emailLabel = __('ui.label_email');
            $identityFieldsHtml = <<<HTML
<div class="form-group">
    <label for="name">$nameLabel</label>
    <input type="text" id="name" name="name" required maxlength="255">
    <div class="form-error" data-field="name"></div>
</div>
<div class="form-group">
    <label for="email">$emailLabel</label>
    <input type="email" id="email" name="email" required>
    <div class="form-error" data-field="email"></div>
</div>
HTML;
        }

        $mediaFieldHtml = '';
        if ($allowMedia) {
            $uploadLabel = __('ui.label_upload');
            $mediaFieldHtml = <<<HTML
<div class="form-group">
    <label for="media">$uploadLabel</label>
    <input type="file" id="media" name="media[]" accept="image/*" multiple>
    <div class="media-preview" id="media-preview"></div>
    <div class="form-error" data-field="media"></div>
</div>
HTML;
        }

        $hiddenFields = '';
        if ($blurtId) {
            $hiddenFields .= '<input type="hidden" name="blurt_id" value="' . $blurtId . '">';
        }
        if ($parentReplyId) {
            $hiddenFields .= '<input type="hidden" name="parent_reply_id" value="' . $parentReplyId . '">';
        }
        if ($isPrivate) {
            $hiddenFields .= '<input type="hidden" name="is_private" value="1">';
        }

        $formId = 'compose-form-' . uniqid();

        return <<<HTML
<form class="compose-form" id="{$formId}" action="{$action}" method="post" enctype="multipart/form-data">
    <input type="hidden" name="csrf_token" value="{$csrfToken}">
    {$hiddenFields}
    {$identityFieldsHtml}
    <div class="form-group">
        <textarea name="content" placeholder="{$placeholder}" required maxlength="{$maxLength}" rows="4">{$defaultContent}</textarea>
        <div class="character-count"><span class="current">0</span> / {$maxLength}</div>
        <div class="form-error" data-field="content"></div>
    </div>
    {$mediaFieldHtml}
    <div class="form-actions">
        <button type="submit" class="btn">{$submitLabel}</button>
    </div>
</form>
HTML;
    }
}
