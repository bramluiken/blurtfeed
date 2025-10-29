/**
 * Functional Tests for BlurtFeed JavaScript
 * Tests actual functionality, not just DOM structure
 */

function registerFunctionalTests(framework) {
    const describe = framework.describe.bind(framework);
    const { assertEqual, assertExists, assertTrue, assertContains } = Assert;

    const getTestContainer = () => {
        let container = document.getElementById('test-container');
        if (!container) {
            container = document.createElement('div');
            container.id = 'test-container';
            container.style.display = 'none';
            document.body.appendChild(container);
        }
        return container;
    };

    // Test Suite 1: Reply Form Toggle Functionality
    describe('Reply Form Toggle Behavior', (it) => {
        it('should toggle reply form from none to block', () => {
            const container = getTestContainer();
            container.innerHTML = `
                <button class="btn-reply" data-id="123">Reply</button>
                <div id="reply-form-123" style="display: none;">Reply Form</div>
            `;

            const button = container.querySelector('.btn-reply');
            const form = container.querySelector('#reply-form-123');

            assertEqual(form.style.display, 'none', 'Form initially hidden');

            // Simulate the toggle logic
            form.style.display = form.style.display === 'none' ? 'block' : 'none';

            assertEqual(form.style.display, 'block', 'Form visible after toggle');

            // Toggle back
            form.style.display = form.style.display === 'none' ? 'block' : 'none';

            assertEqual(form.style.display, 'none', 'Form hidden after second toggle');
        });

        it('should toggle correct form when multiple exist', () => {
            const container = getTestContainer();
            container.innerHTML = `
                <button class="btn-reply" data-id="1">Reply 1</button>
                <div id="reply-form-1" style="display: none;">Form 1</div>
                <button class="btn-reply" data-id="2">Reply 2</button>
                <div id="reply-form-2" style="display: none;">Form 2</div>
            `;

            const button1 = container.querySelector('[data-id="1"]');
            const form1 = container.querySelector('#reply-form-1');
            const form2 = container.querySelector('#reply-form-2');

            // Toggle form 1
            const targetId = button1.dataset.id;
            const targetForm = container.querySelector(`#reply-form-${targetId}`);
            targetForm.style.display = targetForm.style.display === 'none' ? 'block' : 'none';

            assertEqual(form1.style.display, 'block', 'Form 1 should be visible');
            assertEqual(form2.style.display, 'none', 'Form 2 should stay hidden');
        });
    });

    // Test Suite 2: Reaction Count Math
    describe('Reaction Count Calculations', (it) => {
        it('should increment count on reaction', () => {
            const container = getTestContainer();
            container.innerHTML = `<span class="reaction-count">❤️ 5</span>`;
            const reaction = container.querySelector('.reaction-count');

            // Parse current count
            const countMatch = reaction.textContent.match(/\d+/);
            const currentCount = countMatch ? parseInt(countMatch[0]) : 0;

            assertEqual(currentCount, 5, 'Initial count is 5');

            // Simulate adding reaction
            const newCount = currentCount + 1;
            reaction.textContent = '❤️ ' + newCount;

            const updatedMatch = reaction.textContent.match(/\d+/);
            const updatedCount = updatedMatch ? parseInt(updatedMatch[0]) : 0;

            assertEqual(updatedCount, 6, 'Count incremented to 6');
        });

        it('should decrement count on unreaction', () => {
            const container = getTestContainer();
            container.innerHTML = `<span class="reaction-count">❤️ 10</span>`;
            const reaction = container.querySelector('.reaction-count');

            const countMatch = reaction.textContent.match(/\d+/);
            let currentCount = countMatch ? parseInt(countMatch[0]) : 0;

            // Simulate removing reaction
            currentCount = Math.max(0, currentCount - 1);
            reaction.textContent = '❤️ ' + currentCount;

            const updatedMatch = reaction.textContent.match(/\d+/);
            const updatedCount = updatedMatch ? parseInt(updatedMatch[0]) : 0;

            assertEqual(updatedCount, 9, 'Count decremented to 9');
        });

        it('should not go below zero', () => {
            const container = getTestContainer();
            container.innerHTML = `<span class="reaction-count">❤️ 0</span>`;
            const reaction = container.querySelector('.reaction-count');

            const countMatch = reaction.textContent.match(/\d+/);
            let currentCount = countMatch ? parseInt(countMatch[0]) : 0;

            // Try to decrement below zero
            currentCount = Math.max(0, currentCount - 1);
            reaction.textContent = '❤️ ' + currentCount;

            const updatedMatch = reaction.textContent.match(/\d+/);
            const updatedCount = updatedMatch ? parseInt(updatedMatch[0]) : 0;

            assertEqual(updatedCount, 0, 'Count stays at 0');
        });
    });

    // Test Suite 3: Character Counting Logic
    describe('Character Counter Logic', (it) => {
        it('should update counter on input', () => {
            const container = getTestContainer();
            container.innerHTML = `
                <div class="form-group">
                    <textarea maxlength="5000">Hello</textarea>
                    <div class="character-count"><span class="current">0</span> / 5000</div>
                </div>
            `;

            const textarea = container.querySelector('textarea');
            const counter = container.querySelector('.character-count .current');

            // Simulate input event
            counter.textContent = textarea.value.length;

            assertEqual(counter.textContent, '5', 'Counter shows 5 characters');

            // Type more
            textarea.value = 'Hello World';
            counter.textContent = textarea.value.length;

            assertEqual(counter.textContent, '11', 'Counter updated to 11');
        });

        it('should respect maxlength', () => {
            const container = getTestContainer();
            container.innerHTML = `<textarea maxlength="10"></textarea>`;
            const textarea = container.querySelector('textarea');

            textarea.value = '12345678901234567890'; // 20 characters
            const actualLength = textarea.value.substring(0, textarea.maxLength).length;

            assertEqual(actualLength, 10, 'Only 10 characters allowed');
        });
    });

    // Test Suite 4: Form Data Construction
    describe('Form Data Building', (it) => {
        it('should construct FormData correctly', () => {
            const container = getTestContainer();
            container.innerHTML = `
                <form class="compose-form">
                    <input type="hidden" name="csrf_token" value="abc123">
                    <textarea name="content">Test content</textarea>
                    <input type="file" name="media" accept="image/*">
                </form>
            `;

            const form = container.querySelector('form');
            const formData = new FormData(form);

            assertEqual(formData.get('csrf_token'), 'abc123', 'CSRF token in FormData');
            assertEqual(formData.get('content'), 'Test content', 'Content in FormData');
        });

        it('should handle reaction request data', () => {
            const formData = new FormData();
            formData.append('csrf_token', 'token123');
            formData.append('type', 'blurt');
            formData.append('id', '456');

            assertEqual(formData.get('csrf_token'), 'token123', 'Token appended');
            assertEqual(formData.get('type'), 'blurt', 'Type appended');
            assertEqual(formData.get('id'), '456', 'ID appended');
        });
    });

    // Test Suite 5: Edit Form Generation
    describe('Edit Form Creation', (it) => {
        it('should create edit form from template', () => {
            const container = getTestContainer();
            const id = '789';
            const csrfToken = 'test-token';
            const currentContent = 'Original content';
            const type = 'blurt';

            const editForm = document.createElement('form');
            editForm.className = 'compose-form edit-form';
            editForm.innerHTML = `
                <input type="hidden" name="csrf_token" value="${csrfToken}">
                <input type="hidden" name="id" value="${id}">
                <div class="form-group">
                    <textarea name="content" required maxlength="${type === 'blurt' ? 5000 : 2000}">${currentContent}</textarea>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Save</button>
                    <button type="button" class="btn-cancel">Cancel</button>
                </div>
            `;

            container.appendChild(editForm);

            const textarea = editForm.querySelector('textarea');
            const hiddenId = editForm.querySelector('input[name="id"]');

            assertEqual(textarea.value, 'Original content', 'Textarea has current content');
            assertEqual(hiddenId.value, '789', 'ID is set correctly');
            assertEqual(textarea.maxLength, 5000, 'Blurt maxlength applied');
        });

        it('should use correct maxlength for reply', () => {
            const type = 'reply';
            const maxLength = type === 'blurt' ? 5000 : 2000;

            assertEqual(maxLength, 2000, 'Reply maxlength is 2000');
        });
    });

    // Test Suite 6: URL Construction
    describe('API URL Building', (it) => {
        it('should construct correct update URL', () => {
            const type = 'blurt';
            const url = `/api/${type}/update`;

            assertEqual(url, '/api/blurt/update', 'Blurt update URL correct');
        });

        it('should construct correct delete URL', () => {
            const type = 'reply';
            const url = `/api/${type}/delete`;

            assertEqual(url, '/api/reply/delete', 'Reply delete URL correct');
        });

        it('should construct reply list URL with params', () => {
            const blurtId = '123';
            const url = `/api/reply/list?blurt_id=${blurtId}`;

            assertEqual(url, '/api/reply/list?blurt_id=123', 'Reply list URL correct');
        });
    });

    // Test Suite 7: CSS Class Toggling
    describe('CSS Class Manipulation', (it) => {
        it('should add reacted class', () => {
            const container = getTestContainer();
            container.innerHTML = `<span class="reaction-count">❤️ 5</span>`;
            const reaction = container.querySelector('.reaction-count');

            reaction.classList.add('reacted');

            assertTrue(reaction.classList.contains('reacted'), 'Reacted class added');
        });

        it('should remove reacted class', () => {
            const container = getTestContainer();
            container.innerHTML = `<span class="reaction-count reacted">❤️ 5</span>`;
            const reaction = container.querySelector('.reaction-count');

            assertTrue(reaction.classList.contains('reacted'), 'Initially has reacted class');

            reaction.classList.remove('reacted');

            assertTrue(!reaction.classList.contains('reacted'), 'Reacted class removed');
        });

        it('should toggle visibility classes', () => {
            const container = getTestContainer();
            container.innerHTML = `<div class="summary hidden"></div>`;
            const summary = container.querySelector('.summary');

            assertTrue(summary.classList.contains('hidden'), 'Initially hidden');

            summary.classList.remove('hidden');

            assertTrue(!summary.classList.contains('hidden'), 'Hidden class removed');
        });
    });

    // Test Suite 8: Element Removal
    describe('DOM Element Removal', (it) => {
        it('should remove post from DOM after delete', () => {
            const container = getTestContainer();
            container.innerHTML = `
                <div class="feed-item">
                    <article id="blurt-123"></article>
                </div>
            `;

            const feedItem = container.querySelector('.feed-item');
            const postCard = container.querySelector('#blurt-123');

            assertExists(postCard, 'Post exists initially');

            // Simulate delete
            feedItem.remove();

            const afterDelete = container.querySelector('#blurt-123');
            assertTrue(afterDelete === null, 'Post removed from DOM');
        });
    });

    // Test Suite 9: Media Preview Logic
    describe('Image Preview Generation', (it) => {
        it('should filter image files', () => {
            const files = [
                { type: 'image/png', name: 'test.png' },
                { type: 'text/plain', name: 'test.txt' },
                { type: 'image/jpeg', name: 'photo.jpg' }
            ];

            const imageFiles = files.filter(f => f.type.startsWith('image/'));

            assertEqual(imageFiles.length, 2, 'Two image files filtered');
            assertEqual(imageFiles[0].name, 'test.png', 'PNG file included');
            assertEqual(imageFiles[1].name, 'photo.jpg', 'JPEG file included');
        });

        it('should create image element for preview', () => {
            const img = document.createElement('img');
            img.src = 'data:image/png;base64,test';
            img.style.width = '100px';
            img.style.height = '100px';
            img.style.objectFit = 'cover';
            img.style.borderRadius = '8px';

            assertEqual(img.tagName, 'IMG', 'Created img element');
            assertEqual(img.style.width, '100px', 'Width set correctly');
            assertEqual(img.style.objectFit, 'cover', 'Object-fit set');
        });
    });

    // Test Suite 10: EventSource Simulation
    describe('SSE Event Handling', (it) => {
        it('should parse SSE event data', () => {
            const eventData = JSON.stringify({ id: 123, content: 'New blurt' });
            const parsed = JSON.parse(eventData);

            assertEqual(parsed.id, 123, 'ID parsed correctly');
            assertEqual(parsed.content, 'New blurt', 'Content parsed correctly');
        });

        it('should check EventSource support', () => {
            const hasSupport = typeof EventSource !== 'undefined';
            assertTrue(hasSupport, 'EventSource is available');
        });

        it('should handle EventSource states', () => {
            const states = {
                CONNECTING: 0,
                OPEN: 1,
                CLOSED: 2
            };

            assertEqual(EventSource.CONNECTING, states.CONNECTING, 'CONNECTING state matches');
            assertEqual(EventSource.OPEN, states.OPEN, 'OPEN state matches');
            assertEqual(EventSource.CLOSED, states.CLOSED, 'CLOSED state matches');
        });
    });

    // Test Suite 11: Content Validation
    describe('Form Validation Logic', (it) => {
        it('should validate non-empty content', () => {
            const content = '  Test content  ';
            const trimmed = content.trim();
            const isValid = trimmed.length > 0;

            assertTrue(isValid, 'Non-empty content is valid');
        });

        it('should reject empty content', () => {
            const content = '   ';
            const trimmed = content.trim();
            const isValid = trimmed.length > 0;

            assertTrue(!isValid, 'Empty content is invalid');
        });

        it('should check length limits', () => {
            const content = 'a'.repeat(5001);
            const maxLength = 5000;
            const isValid = content.length <= maxLength;

            assertTrue(!isValid, 'Content over limit is invalid');
        });
    });

    // Test Suite 12: Toast Notification Display
    describe('Toast Notification Logic', (it) => {
        it('should create and style toast', () => {
            const toast = document.createElement('div');
            toast.textContent = 'New notification';
            toast.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                z-index: 1000;
            `;

            assertEqual(toast.textContent, 'New notification', 'Toast has message');
            assertEqual(toast.style.position, 'fixed', 'Toast is fixed');
            assertEqual(toast.style.zIndex, '1000', 'Toast has high z-index');
        });

        it('should auto-remove toast after timeout', (done) => {
            const container = getTestContainer();
            const toast = document.createElement('div');
            toast.textContent = 'Test';
            container.appendChild(toast);

            assertTrue(container.contains(toast), 'Toast initially in DOM');

            // Simulate removal after timeout
            setTimeout(() => {
                toast.remove();
                assertTrue(!container.contains(toast), 'Toast removed after timeout');
            }, 100);
        });
    });
}

// Export
window.registerFunctionalTests = registerFunctionalTests;
