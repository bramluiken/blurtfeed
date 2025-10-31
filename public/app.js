// BlurtFeed Client-Side JavaScript

(function() {
    'use strict';

    // Debug logging helper
    function debugLog(...args) {
        if (window.BlurtFeed?.debug) {
            console.log('[BlurtFeed Debug]', ...args);
        }
    }

    // Error mapping - maps backend error messages to translation keys
    const errorKeyMap = {
        'Content is required': 'errors.content_required',
        'Content too long (max 5000 characters)': 'errors.content_too_long_blurt',
        'Content too long (max 2000 characters)': 'errors.content_too_long_reply',
        'Rate limit exceeded. Please wait before posting again.': 'errors.rate_limit_exceeded',
        'Rate limit exceeded. Please wait before replying again.': 'errors.rate_limit_exceeded',
        'Name and email are required': 'errors.name_email_required',
        'Invalid email address': 'errors.invalid_email',
        'Maximum 4 images allowed': 'errors.max_images',
        'Invalid CSRF token': 'errors.invalid_csrf',
        'Invalid authentication token': 'errors.invalid_token',
        'You must be logged in to react': 'errors.login_required'
    };

    // Get translated error message or use full error in debug mode
    function getErrorMessage(errorText) {
        if (window.BlurtFeed?.debug) {
            // In debug mode, show full technical error
            return errorText;
        }

        // In production, try to find translation key and use translated version
        const errorKey = errorKeyMap[errorText];
        if (errorKey && window.BlurtFeed?.translations?.[errorKey]) {
            return window.BlurtFeed.translations[errorKey];
        }

        // Fallback to generic error translation if available
        if (window.BlurtFeed?.translations?.['errors.generic_error']) {
            return window.BlurtFeed.translations['errors.generic_error'];
        }

        // Final fallback to original error
        return errorText;
    }

    // Handle HTTP response and extract error message
    function getErrorFromResponse(response, result) {
        // If we have an error in the result, use it
        if (result && result.error) {
            return result.error;
        }

        // Check HTTP status code
        if (response && !response.ok) {
            if (response.status >= 500) {
                // Server error (500-599)
                return window.BlurtFeed?.translations?.['errors.server_error'] || 'Server error';
            } else if (response.status >= 400) {
                // Client error (400-499)
                return window.BlurtFeed?.translations?.['errors.generic_error'] || 'An error occurred';
            }
        }

        // Generic fallback
        return window.BlurtFeed?.translations?.['errors.generic_error'] || 'An error occurred';
    }

    // Display error message for a form field
    function displayFormError(form, fieldName, errorMessage) {
        clearFormErrors(form);

        const errorContainer = form.querySelector(`.form-error[data-field="${fieldName}"]`);
        if (errorContainer) {
            const displayMessage = getErrorMessage(errorMessage);
            errorContainer.textContent = displayMessage;
            errorContainer.style.display = 'block';

            // Add error class to input field
            const input = form.querySelector(`[name="${fieldName}"]`);
            if (input) {
                input.classList.add('input-error');
            }
        }
    }

    // Clear all error messages from form
    function clearFormErrors(form) {
        const errorContainers = form.querySelectorAll('.form-error');
        errorContainers.forEach(container => {
            container.textContent = '';
            container.style.display = 'none';
        });

        const errorInputs = form.querySelectorAll('.input-error');
        errorInputs.forEach(input => {
            input.classList.remove('input-error');
        });
    }

    // Determine which field the error relates to based on error message
    function detectErrorField(errorMessage) {
        const message = errorMessage.toLowerCase();

        if (message.includes('email') && message.includes('name')) {
            return 'name'; // Name/email errors show on name field
        }
        if (message.includes('email')) {
            return 'email';
        }
        if (message.includes('name')) {
            return 'name';
        }
        if (message.includes('content') || message.includes('too long')) {
            return 'content';
        }
        if (message.includes('image') || message.includes('upload') || message.includes('file')) {
            return 'media';
        }

        // Default to content field for generic errors
        return 'content';
    }

    // Get CSRF token
    function getCsrfToken() {
        return document.getElementById('csrf-token')?.value || '';
    }

    // ApiClient - Centralized fetch API wrapper
    class ApiClient {
        /**
         * Make a POST request to an API endpoint
         * @param {string} endpoint - The API endpoint
         * @param {Object} data - Data to send (will be converted to FormData)
         * @param {FormData} formData - Optional pre-built FormData (if provided, data is ignored)
         * @returns {Promise<Object>} - JSON response
         */
        static async post(endpoint, data = {}, formData = null) {
            const payload = formData || new FormData();

            if (!formData) {
                // Add CSRF token automatically
                payload.append('csrf_token', getCsrfToken());

                // Add all data fields
                Object.entries(data).forEach(([key, value]) => {
                    if (value !== null && value !== undefined) {
                        payload.append(key, value);
                    }
                });
            } else {
                // Ensure CSRF token is in provided FormData
                if (!payload.has('csrf_token')) {
                    payload.append('csrf_token', getCsrfToken());
                }
            }

            const response = await fetch(endpoint, {
                method: 'POST',
                body: payload
            });

            return {
                response,
                result: await response.json()
            };
        }

        /**
         * Make a GET request to an API endpoint
         * @param {string} endpoint - The API endpoint
         * @returns {Promise<Object>} - JSON response
         */
        static async get(endpoint) {
            const response = await fetch(endpoint);
            return {
                response,
                result: await response.json()
            };
        }
    }

    // Form submission helper
    /**
     * Submit a form with standardized error handling
     * @param {HTMLFormElement} form - The form element
     * @param {string} endpoint - The API endpoint
     * @param {Function} onSuccess - Callback for successful submission
     * @param {FormData} customFormData - Optional custom FormData
     */
    async function submitFormWithErrorHandling(form, endpoint, onSuccess, customFormData = null) {
        clearFormErrors(form);

        try {
            const formData = customFormData || new FormData(form);
            const { response, result } = await ApiClient.post(endpoint, {}, formData);

            if (result.success) {
                onSuccess(result);
            } else {
                handleFormError(form, response, result);
            }
        } catch (error) {
            handleNetworkError(form, error);
        }
    }

    /**
     * Handle form error response
     */
    function handleFormError(form, response, result) {
        const errorMessage = getErrorFromResponse(response, result);
        const fieldName = detectErrorField(errorMessage);
        displayFormError(form, fieldName, errorMessage);
    }

    /**
     * Handle network error
     */
    function handleNetworkError(form, error) {
        console.error('Network error:', error);
        const translations = window.BlurtFeed?.translations || {};
        const networkError = translations['errors.network_error'] || 'Network error';
        displayFormError(form, 'content', networkError);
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

            // Clear previous errors
            clearFormErrors(form);

            try {
                const response = await fetch('/api/admin/send-verification', {
                    method: 'POST',
                    body: formData
                });

                const result = await response.json();

                if (result.success) {
                    alert('Verification link sent! Check your email.');
                } else {
                    // Display error inline
                    const errorMessage = getErrorFromResponse(response, result);
                    const fieldName = detectErrorField(errorMessage);
                    displayFormError(form, fieldName, errorMessage);
                }
            } catch (error) {
                console.error('Error sending verification:', error);
                const networkError = window.BlurtFeed?.translations?.['errors.network_error'] || 'Connection error';
                displayFormError(form, 'email', networkError);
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

            // Clear previous errors
            clearFormErrors(form);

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
                    // Display error inline
                    const errorMessage = getErrorFromResponse(response, result);
                    const fieldName = detectErrorField(errorMessage);
                    displayFormError(form, fieldName, errorMessage);
                }
            } catch (error) {
                console.error('Error updating identity:', error);
                const networkError = window.BlurtFeed?.translations?.['errors.network_error'] || 'Connection error';
                displayFormError(form, 'name', networkError);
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

                // Clear previous errors
                clearFormErrors(form);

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
                        // Display error inline
                        const errorMessage = getErrorFromResponse(response, result);
                        const fieldName = detectErrorField(errorMessage);
                        displayFormError(form, fieldName, errorMessage);

                        debugLog('Form submission error:', errorMessage, 'Field:', fieldName);
                    }
                } catch (error) {
                    console.error('Form submission error:', error);
                    // Network error or JSON parse error
                    const networkError = window.BlurtFeed?.translations?.['errors.network_error'] || 'Connection error';
                    displayFormError(form, 'content', networkError);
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
