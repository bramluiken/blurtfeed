// BlurtFeed Client-Side JavaScript

(function() {
    'use strict';

    // Debug logging helper
    function debugLog(...args) {
        if (window.BlurtFeed?.debug) {
            console.log('[BlurtFeed Debug]', ...args);
        }
    }

    // Get CSRF token
    function getCsrfToken() {
        return document.getElementById('csrf-token')?.value || '';
    }

    // Initialize
    function init() {
        debugLog('Initializing BlurtFeed...');
        initializeForms();
        initializeReplyButtons();
        initializeReactionButtons();
        initializeEditButtons();
        initializeDeleteButtons();
        initializePinButtons();
        initializeCharacterCounters();
        initializeMediaPreviews();
        initializeSSE();
        initializeAdminEmailForm();
        initializeIdentityForm();
        initializeNavToggle();
        debugLog('BlurtFeed initialized successfully');
    }

    // Mobile navigation toggle
    function initializeNavToggle() {
        const toggle = document.getElementById('nav-toggle');
        const nav = document.getElementById('main-nav');

        if (!toggle || !nav) return;

        const toggleText = toggle.querySelector('.nav-toggle-text');
        const menuOpenText = window.BlurtFeed?.nav?.menuOpen || 'Menu';
        const menuCloseText = window.BlurtFeed?.nav?.menuClose || 'Close menu';

        toggle.addEventListener('click', function() {
            const isExpanded = nav.classList.toggle('expanded');
            if (toggleText) {
                toggleText.textContent = isExpanded ? menuCloseText : menuOpenText;
            }
        });
    }

    // Admin email verification form
    function initializeAdminEmailForm() {
        const form = document.getElementById('admin-email-form');
        if (!form) return;

        form.addEventListener('submit', async (e) => {
            e.preventDefault();

            const formData = new FormData(form);

            try {
                const response = await fetch('/api/admin/send-verification', {
                    method: 'POST',
                    body: formData
                });

                const result = await response.json();

                if (result.success) {
                    alert('Verification link sent! Check your email.');
                } else {
                    alert('Error: ' + (result.error || 'Failed to send verification link'));
                }
            } catch (error) {
                console.error('Error sending verification:', error);
                alert('Failed to send verification link');
            }
        });
    }

    // Identity form
    function initializeIdentityForm() {
        const form = document.getElementById('identity-form');
        if (!form) return;

        form.addEventListener('submit', async (e) => {
            e.preventDefault();

            const formData = new FormData(form);

            try {
                const response = await fetch('/api/user/update-identity', {
                    method: 'POST',
                    body: formData
                });

                const result = await response.json();

                if (result.success) {
                    alert(result.message || 'Identiteit succesvol bijgewerkt!');
                    // If email changed, user will be logged out, redirect to home
                    if (result.message.includes('verification')) {
                        window.location.href = '/';
                    } else {
                        location.reload();
                    }
                } else {
                    alert('Fout: ' + (result.error || 'Kon identiteit niet bijwerken'));
                }
            } catch (error) {
                console.error('Error updating identity:', error);
                alert('Er is een fout opgetreden bij het bijwerken van je identiteit');
            }
        });
    }

    // Form submission handler
    function initializeForms() {
        document.addEventListener('submit', async (e) => {
            if (e.target.classList.contains('compose-form')) {
                e.preventDefault();

                const form = e.target;
                const formData = new FormData(form);

                try {
                    const response = await fetch(form.action, {
                        method: 'POST',
                        body: formData
                    });

                    const result = await response.json();

                    if (result.success) {
                        // Reload page to show new content
                        window.location.reload();
                    } else {
                        console.error('Form submission error:', result.error || 'An error occurred');
                    }
                } catch (error) {
                    console.error('Form submission error:', error);
                }
            }
        });
    }

    // Reply buttons - toggles entire replies section (replies + reply form)
    function initializeReplyButtons() {
        document.addEventListener('click', (e) => {
            if (e.target.classList.contains('btn-reply')) {
                const blurtId = e.target.dataset.id;
                debugLog('Reply button clicked for blurt:', blurtId);
                const repliesSection = document.getElementById('replies-section-' + blurtId);

                if (repliesSection) {
                    repliesSection.classList.toggle('hidden');
                    debugLog('Toggled replies section visibility');
                } else {
                    debugLog('Warning: Replies section not found for blurt:', blurtId);
                }
            }
        });
    }

    // Reaction buttons
    function initializeReactionButtons() {
        document.addEventListener('click', async (e) => {
            if (e.target.classList.contains('reaction-count')) {
                const type = e.target.dataset.type;
                const id = e.target.dataset.id;

                const formData = new FormData();
                formData.append('csrf_token', getCsrfToken());
                formData.append('type', type);
                formData.append('id', id);

                try {
                    const response = await fetch('/api/react', {
                        method: 'POST',
                        body: formData
                    });

                    const result = await response.json();

                    if (result.success) {
                        // Toggle reacted class
                        if (result.data.reacted) {
                            e.target.classList.add('reacted');
                        } else {
                            e.target.classList.remove('reacted');
                        }

                        // Update count
                        const countMatch = e.target.textContent.match(/\d+/);
                        const currentCount = countMatch ? parseInt(countMatch[0]) : 0;
                        const newCount = result.data.reacted ? currentCount + 1 : currentCount - 1;
                        const heartEmoji = window.BlurtFeed?.emoji?.heart || '❤️';
                        e.target.textContent = heartEmoji + ' ' + newCount;
                    } else {
                        console.error('Reaction error:', result.error || 'Failed to react');
                    }
                } catch (error) {
                    console.error('Reaction error:', error);
                }
            }
        });
    }

    // Edit buttons
    function initializeEditButtons() {
        document.addEventListener('click', (e) => {
            if (e.target.classList.contains('btn-edit')) {
                const id = e.target.dataset.id;
                const type = e.target.dataset.type;
                const postCard = document.getElementById(type + '-' + id);

                if (!postCard) return;

                const contentDiv = postCard.querySelector('.post-card__content');
                // Use raw content from data attribute to preserve markdown formatting
                const currentContent = contentDiv.dataset.rawContent || contentDiv.textContent.trim();

                // Create edit form
                const editForm = document.createElement('form');
                editForm.className = 'compose-form edit-form';
                editForm.innerHTML = `
                    <input type="hidden" name="csrf_token" value="${getCsrfToken()}">
                    <input type="hidden" name="id" value="${id}">
                    <div class="form-group">
                        <textarea name="content" required maxlength="${type === 'blurt' ? 5000 : 2000}">${currentContent}</textarea>
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">Save</button>
                        <button type="button" class="btn-cancel">Cancel</button>
                    </div>
                `;

                // Handle submission
                editForm.addEventListener('submit', async (e) => {
                    e.preventDefault();

                    const formData = new FormData(editForm);

                    try {
                        const response = await fetch(`/api/${type}/update`, {
                            method: 'POST',
                            body: formData
                        });

                        const result = await response.json();

                        if (result.success) {
                            window.location.reload();
                        } else {
                            console.error('Update error:', result.error || 'Failed to update');
                        }
                    } catch (error) {
                        console.error('Update error:', error);
                    }
                });

                // Handle cancel
                editForm.querySelector('.btn-cancel').addEventListener('click', () => {
                    contentDiv.style.display = 'block';
                    editForm.remove();
                });

                // Replace content with form
                contentDiv.style.display = 'none';
                contentDiv.parentNode.insertBefore(editForm, contentDiv);
            }
        });
    }

    // Delete buttons
    function initializeDeleteButtons() {
        document.addEventListener('click', async (e) => {
            if (e.target.classList.contains('btn-delete')) {
                if (!confirm('Are you sure you want to delete this post?')) {
                    return;
                }

                const id = e.target.dataset.id;
                const type = e.target.dataset.type;

                const formData = new FormData();
                formData.append('csrf_token', getCsrfToken());
                formData.append('id', id);

                try {
                    const response = await fetch(`/api/${type}/delete`, {
                        method: 'POST',
                        body: formData
                    });

                    const result = await response.json();

                    if (result.success) {
                        // Remove post from DOM
                        const postCard = document.getElementById(type + '-' + id);
                        if (postCard) {
                            postCard.closest('.blurt-card, .reply-card').remove();
                        }
                    } else {
                        console.error('Delete error:', result.error || 'Failed to delete');
                    }
                } catch (error) {
                    console.error('Delete error:', error);
                }
            }
        });
    }

    // Pin buttons
    function initializePinButtons() {
        document.addEventListener('click', async (e) => {
            if (e.target.classList.contains('btn-pin')) {
                const id = e.target.dataset.id;

                const formData = new FormData();
                formData.append('csrf_token', getCsrfToken());
                formData.append('id', id);

                try {
                    const response = await fetch('/api/blurt/pin', {
                        method: 'POST',
                        body: formData
                    });

                    const result = await response.json();

                    if (result.success) {
                        window.location.reload();
                    } else {
                        console.error('Pin error:', result.error || 'Failed to pin/unpin');
                    }
                } catch (error) {
                    console.error('Pin error:', error);
                }
            }
        });
    }

    // Show more replies
    document.addEventListener('click', async (e) => {
        if (e.target.classList.contains('btn-show-more')) {
            const blurtId = e.target.dataset.blurtId;

            try {
                const response = await fetch(`/api/reply/list?blurt_id=${blurtId}`);
                const replies = await response.json();

                const repliesSection = document.getElementById('replies-section-' + blurtId);
                const repliesContainer = repliesSection?.querySelector('.replies-container');

                if (repliesContainer) {
                    repliesContainer.innerHTML = '';

                    replies.forEach(reply => {
                        const replyDiv = document.createElement('div');
                        replyDiv.className = 'reply-card';
                        // Note: In a real implementation, you'd use a proper template or render function
                        replyDiv.innerHTML = `<div class="post-card post-card--reply">${reply.content}</div>`;
                        repliesContainer.appendChild(replyDiv);
                    });
                }

                e.target.remove();
            } catch (error) {
                console.error('Load replies error:', error);
            }
        }
    });

    // Character counters
    function initializeCharacterCounters() {
        document.addEventListener('input', (e) => {
            if (e.target.tagName === 'TEXTAREA') {
                const counter = e.target.closest('.form-group')?.querySelector('.character-count .current');
                if (counter) {
                    counter.textContent = e.target.value.length;
                }
            }
        });
    }

    // Media previews
    function initializeMediaPreviews() {
        document.addEventListener('change', (e) => {
            if (e.target.type === 'file' && e.target.accept.includes('image')) {
                const preview = document.getElementById('media-preview');
                if (!preview) return;

                preview.innerHTML = '';

                Array.from(e.target.files).forEach(file => {
                    if (file.type.startsWith('image/')) {
                        const reader = new FileReader();
                        reader.onload = (e) => {
                            const img = document.createElement('img');
                            img.src = e.target.result;
                            img.style.width = '100px';
                            img.style.height = '100px';
                            img.style.objectFit = 'cover';
                            img.style.borderRadius = '8px';
                            preview.appendChild(img);
                        };
                        reader.readAsDataURL(file);
                    }
                });
            }
        });
    }

    // Server-Sent Events for real-time updates
    function initializeSSE() {
        if (!window.EventSource) {
            console.log('SSE not supported, falling back to polling');
            // Fallback to polling every 30 seconds
            setInterval(() => {
                // Simple implementation: reload if on feed page
                if (window.location.pathname === '/') {
                    fetch('/api/notifications')
                        .then(r => r.json())
                        .then(data => {
                            // Update notification badge if needed
                            console.log('Polled for updates', data);
                        })
                        .catch(err => console.error('Poll error:', err));
                }
            }, 30000);
            return;
        }

        const eventSource = new EventSource('/stream');

        eventSource.addEventListener('new_blurt', (e) => {
            const data = JSON.parse(e.data);
            showNotification('New blurt posted');
            // Optionally reload or prepend to feed
        });

        eventSource.addEventListener('new_reply', (e) => {
            const data = JSON.parse(e.data);
            showNotification('New reply');
        });

        eventSource.addEventListener('new_notification', (e) => {
            const data = JSON.parse(e.data);
            showNotification('New notification');
            // Update notification badge
        });

        eventSource.onerror = (e) => {
            console.error('SSE error:', e);
            eventSource.close();
        };
    }

    // Simple notification toast
    function showNotification(message) {
        const toast = document.createElement('div');
        toast.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            background: #333;
            color: white;
            padding: 1rem 1.5rem;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.3);
            z-index: 1000;
            animation: slideIn 0.3s ease;
        `;
        toast.textContent = message;

        document.body.appendChild(toast);

        setTimeout(() => {
            toast.style.animation = 'slideOut 0.3s ease';
            setTimeout(() => toast.remove(), 300);
        }, 3000);
    }

    // Add CSS animations
    const style = document.createElement('style');
    style.textContent = `
        @keyframes slideIn {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }
        @keyframes slideOut {
            from {
                transform: translateX(0);
                opacity: 1;
            }
            to {
                transform: translateX(100%);
                opacity: 0;
            }
        }
    `;
    document.head.appendChild(style);

    // Initialize when DOM is ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
