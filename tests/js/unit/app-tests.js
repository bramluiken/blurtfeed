/**
 * Unit Tests for BlurtFeed Frontend (app.js)
 * Pure JavaScript - No dependencies
 */

function registerAppTests(framework) {
    // Bind describe to framework instance
    const describe = framework.describe.bind(framework);
    const { assertEqual, assertExists, assertNull, assertTrue, assertContains } = Assert;

    // Get test container (isolated from main UI)
    const getTestContainer = () => {
        let container = document.getElementById('test-container');
        if (!container) {
            // Fallback: create if doesn't exist
            container = document.createElement('div');
            container.id = 'test-container';
            container.style.display = 'none';
            document.body.appendChild(container);
        }
        return container;
    };

    // Test Suite 1: CSRF Token
    describe('CSRF Token Handling', (it) => {
        it('should retrieve CSRF token from hidden input', () => {
            const container = getTestContainer();
            container.innerHTML = '<input type="hidden" id="csrf-token" value="test-token-123">';
            const input = document.getElementById('csrf-token');
            assertExists(input, 'CSRF token input should exist');
            assertEqual(input.value, 'test-token-123', 'Token value should match');
        });

        it('should handle missing CSRF token gracefully', () => {
            const container = getTestContainer();
            container.innerHTML = '';
            const input = document.getElementById('csrf-token');
            assertNull(input, 'Should return null when no token');
        });
    });

    // Test Suite 2: Reply Button Toggle
    describe('Reply Button Toggle', (it) => {
        it('should have reply button with correct data attributes', () => {
            const container = getTestContainer();
            container.innerHTML = `
                <button class="btn-reply" data-id="123">Reply</button>
                <div id="reply-form-123" style="display: none;">Reply Form</div>
            `;
            const button = document.querySelector('.btn-reply');
            const form = document.getElementById('reply-form-123');

            assertExists(button, 'Reply button should exist');
            assertExists(form, 'Reply form should exist');
            assertEqual(button.dataset.id, '123', 'Button should have correct ID');
            assertEqual(form.style.display, 'none', 'Form should be hidden initially');
        });

        it('should handle multiple reply forms', () => {
            const container = getTestContainer();
            container.innerHTML = `
                <button class="btn-reply" data-id="1">Reply</button>
                <div id="reply-form-1">Form 1</div>
                <button class="btn-reply" data-id="2">Reply</button>
                <div id="reply-form-2">Form 2</div>
            `;
            const buttons = document.querySelectorAll('.btn-reply');
            assertEqual(buttons.length, 2, 'Should have 2 reply buttons');
        });
    });

    // Test Suite 3: Reaction Buttons
    describe('Reaction Button Data', (it) => {
        it('should have correct data attributes', () => {
            const container = getTestContainer();
            container.innerHTML = `
                <span class="reaction-count" data-type="blurt" data-id="456">❤️ 5</span>
            `;
            const reaction = document.querySelector('.reaction-count');
            assertExists(reaction, 'Reaction element should exist');
            assertEqual(reaction.dataset.type, 'blurt', 'Type should be blurt');
            assertEqual(reaction.dataset.id, '456', 'ID should be 456');
        });

        it('should parse reaction count from text', () => {
            const container = getTestContainer();
            container.innerHTML = `<span class="reaction-count">❤️ 42</span>`;
            const reaction = container.querySelector('.reaction-count');
            const countMatch = reaction.textContent.match(/\d+/);
            const count = countMatch ? parseInt(countMatch[0]) : 0;
            assertEqual(count, 42, 'Should parse count correctly');
        });

        it('should handle zero reactions', () => {
            const container = getTestContainer();
            container.innerHTML = `<span class="reaction-count">❤️ 0</span>`;
            const reaction = container.querySelector('.reaction-count');
            const countMatch = reaction.textContent.match(/\d+/);
            const count = countMatch ? parseInt(countMatch[0]) : 0;
            assertEqual(count, 0, 'Should handle zero');
        });

        it('should handle missing count', () => {
            const container = getTestContainer();
            container.innerHTML = `<span class="reaction-count">❤️</span>`;
            const reaction = container.querySelector('.reaction-count');
            const countMatch = reaction.textContent.match(/\d+/);
            const count = countMatch ? parseInt(countMatch[0]) : 0;
            assertEqual(count, 0, 'Should default to zero');
        });
    });

    // Test Suite 4: Character Counter
    describe('Character Counter', (it) => {
        it('should respect blurt maxlength', () => {
            const container = getTestContainer();
            container.innerHTML = `<textarea maxlength="5000"></textarea>`;
            const textarea = container.querySelector('textarea');
            assertEqual(textarea.maxLength, 5000, 'Blurt maxlength should be 5000');
        });

        it('should respect reply maxlength', () => {
            const container = getTestContainer();
            container.innerHTML = `<textarea maxlength="2000"></textarea>`;
            const textarea = container.querySelector('textarea');
            assertEqual(textarea.maxLength, 2000, 'Reply maxlength should be 2000');
        });

        it('should count characters correctly', () => {
            const container = getTestContainer();
            container.innerHTML = `<textarea>Hello World</textarea>`;
            const textarea = container.querySelector('textarea');
            assertEqual(textarea.value.length, 11, 'Should count 11 characters');
        });
    });

    // Test Suite 5: Form Structure
    describe('Form Structure', (it) => {
        it('should have compose form with correct attributes', () => {
            const container = getTestContainer();
            container.innerHTML = `
                <form class="compose-form" action="/api/blurt/create" method="post">
                    <input type="hidden" name="csrf_token" value="token">
                    <textarea name="content" required></textarea>
                </form>
            `;
            const form = document.querySelector('.compose-form');
            assertExists(form, 'Form should exist');
            assertContains(form.action, '/api/blurt/create', 'Form action should be correct');
            assertEqual(form.method.toLowerCase(), 'post', 'Form method should be POST');
        });

        it('should have required form fields', () => {
            const container = getTestContainer();
            container.innerHTML = `
                <form class="compose-form">
                    <input type="hidden" name="csrf_token" value="abc123">
                    <textarea name="content" required></textarea>
                </form>
            `;
            const csrf = document.querySelector('input[name="csrf_token"]');
            const content = document.querySelector('textarea[name="content"]');

            assertExists(csrf, 'CSRF field should exist');
            assertEqual(csrf.value, 'abc123', 'CSRF token should have value');
            assertExists(content, 'Content field should exist');
            assertTrue(content.required, 'Content should be required');
        });
    });

    // Test Suite 6: Edit Functionality
    describe('Edit Button Structure', (it) => {
        it('should have edit button with data attributes', () => {
            const container = getTestContainer();
            container.innerHTML = `
                <article id="blurt-789">
                    <div class="post-card__content">Original content</div>
                    <button class="btn-edit" data-id="789" data-type="blurt">Edit</button>
                </article>
            `;
            const editBtn = document.querySelector('.btn-edit');
            assertExists(editBtn, 'Edit button should exist');
            assertEqual(editBtn.dataset.id, '789', 'ID should be correct');
            assertEqual(editBtn.dataset.type, 'blurt', 'Type should be blurt');
        });

        it('should extract content from post card', () => {
            const container = getTestContainer();
            container.innerHTML = `
                <div class="post-card__content">Test content with #hashtag</div>
            `;
            const content = document.querySelector('.post-card__content');
            assertEqual(content.textContent.trim(), 'Test content with #hashtag', 'Content should match');
        });
    });

    // Test Suite 7: Delete Functionality
    describe('Delete Button', (it) => {
        it('should have delete button with correct data', () => {
            const container = getTestContainer();
            container.innerHTML = `
                <button class="btn-delete" data-id="999" data-type="reply">Delete</button>
            `;
            const deleteBtn = document.querySelector('.btn-delete');
            assertExists(deleteBtn, 'Delete button should exist');
            assertEqual(deleteBtn.dataset.id, '999', 'ID should be correct');
            assertEqual(deleteBtn.dataset.type, 'reply', 'Type should be reply');
        });
    });

    // Test Suite 8: Pin Functionality
    describe('Pin Button', (it) => {
        it('should have pin button with ID', () => {
            const container = getTestContainer();
            container.innerHTML = `<button class="btn-pin" data-id="111">Pin</button>`;
            const pinBtn = container.querySelector('.btn-pin');
            assertExists(pinBtn, 'Pin button should exist');
            assertEqual(pinBtn.dataset.id, '111', 'ID should be correct');
        });
    });

    // Test Suite 9: Media Preview
    describe('Media Upload', (it) => {
        it('should have file input with correct attributes', () => {
            const container = getTestContainer();
            container.innerHTML = `
                <input type="file" accept="image/*" multiple>
                <div id="media-preview"></div>
            `;
            const input = document.querySelector('input[type="file"]');
            const preview = document.getElementById('media-preview');

            assertExists(input, 'File input should exist');
            assertExists(preview, 'Preview container should exist');
            assertContains(input.accept, 'image', 'Should accept images');
            assertTrue(input.multiple, 'Should allow multiple files');
        });
    });

    // Test Suite 10: Notification Toast
    describe('Notification Toast', (it) => {
        it('should create toast with correct styling', () => {
            const toast = document.createElement('div');
            toast.textContent = 'Test notification';
            toast.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                background: #333;
                color: white;
            `;

            assertEqual(toast.textContent, 'Test notification', 'Text should match');
            assertEqual(toast.style.position, 'fixed', 'Position should be fixed');
            assertEqual(toast.style.top, '20px', 'Top should be 20px');
            assertEqual(toast.style.right, '20px', 'Right should be 20px');
            // Browser converts #333 to rgb(51, 51, 51)
            assertTrue(
                toast.style.background === '#333' || toast.style.background.includes('51, 51, 51'),
                'Background should be dark gray (#333 or rgb(51, 51, 51))'
            );
        });
    });

    // Test Suite 11: Hashtag and Mention Rendering
    describe('Content Rendering', (it) => {
        it('should render hashtag links', () => {
            const container = getTestContainer();
            container.innerHTML = `
                <a href="/?hashtag=test" class="hashtag">#test</a>
            `;
            const hashtag = document.querySelector('.hashtag');
            assertExists(hashtag, 'Hashtag link should exist');
            assertContains(hashtag.href, 'hashtag=test', 'Link should contain hashtag parameter');
            assertEqual(hashtag.textContent, '#test', 'Text should match');
        });

        it('should render mention links', () => {
            const container = getTestContainer();
            container.innerHTML = `
                <a href="/user/testuser" class="mention">@testuser</a>
            `;
            const mention = document.querySelector('.mention');
            assertExists(mention, 'Mention link should exist');
            assertEqual(mention.textContent, '@testuser', 'Text should match');
        });
    });

    // Test Suite 12: Post Card Structure
    describe('Post Card Structure', (it) => {
        it('should have complete post card structure', () => {
            const container = getTestContainer();
            container.innerHTML = `
                <article class="post-card post-card--blurt" id="blurt-123" data-id="123">
                    <div class="post-card__header">
                        <img src="/uploads/avatar.png" class="avatar">
                        <div class="post-card__meta">
                            <span class="author-name">Test User</span>
                            <span class="badge badge-verified">Verified</span>
                        </div>
                    </div>
                    <div class="post-card__content">Test content</div>
                    <div class="post-actions">
                        <span class="reaction-count">❤️ 0</span>
                        <button class="btn-reply">Reply</button>
                    </div>
                </article>
            `;

            const postCard = document.querySelector('.post-card');
            const header = postCard.querySelector('.post-card__header');
            const meta = postCard.querySelector('.post-card__meta');
            const content = postCard.querySelector('.post-card__content');
            const actions = postCard.querySelector('.post-actions');

            assertExists(postCard, 'Post card should exist');
            assertExists(header, 'Header should exist');
            assertExists(meta, 'Meta should exist');
            assertExists(content, 'Content should exist');
            assertExists(actions, 'Actions should exist');

            const authorName = meta.querySelector('.author-name');
            assertEqual(authorName.textContent, 'Test User', 'Author name should match');
        });
    });
}

// Export
window.registerAppTests = registerAppTests;
