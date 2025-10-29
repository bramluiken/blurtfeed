# JavaScript Tests

Zero-dependency JavaScript/Frontend tests for BlurtFeed.

## 🎯 Philosophy

**Zero Dependencies** - True to BlurtFeed's core principle, all frontend tests run in pure JavaScript with no npm packages, no build step, and no external dependencies.

## 📁 Structure

```
tests/js/
├── test-framework.js         # Pure JS test framework
├── test-runner.html          # Browser-based test runner UI
├── unit/
│   └── app-tests.js         # Unit tests for app.js
└── E2E_TEST_CHECKLIST.md    # Manual E2E testing checklist
```

## 🚀 Running Tests

### Unit Tests (Automated)

1. **Deploy to server** (or run locally):
   ```bash
   # Copy tests to server
   scp -r tests/js root@bramluiken.nl:/var/www/bramluiken.nl/tests/
   ```

2. **Open test runner in browser**:
   ```
   https://bramluiken.nl/tests/js/test-runner.html
   ```

3. **Click "Run All Tests"** - Results appear in the console

### E2E Tests (Manual)

Use the comprehensive checklist:
```
tests/js/E2E_TEST_CHECKLIST.md
```

Print or open in editor and check off each item while testing.

## ✅ Test Coverage

### Unit Tests (Automated)

**Structural Tests** (`app-tests.js` - 22 tests):
- ✅ CSRF Token handling
- ✅ Reply button toggle
- ✅ Reaction button data & parsing
- ✅ Character counter (maxlength, counting)
- ✅ Form structure validation
- ✅ Edit button functionality
- ✅ Delete button structure
- ✅ Pin button structure
- ✅ Media upload elements
- ✅ Notification toast styling
- ✅ Hashtag rendering
- ✅ Mention rendering
- ✅ Post card structure

**Functional Tests** (`app-functional-tests.js` - 30+ tests in 12 suites):
- ✅ Reply form toggle behavior (show/hide logic)
- ✅ Reaction count calculations (increment/decrement, never below zero)
- ✅ Character counting logic (real-time updates, maxlength enforcement)
- ✅ Form data construction (FormData building, file handling)
- ✅ Edit form generation (dynamic HTML, correct maxlengths)
- ✅ API URL building (correct endpoints for CRUD)
- ✅ CSS class manipulation (add/remove/toggle reacted state)
- ✅ DOM element removal (post deletion from feed)
- ✅ Image preview logic (file type filtering, preview generation)
- ✅ SSE event handling (JSON parsing, EventSource states)
- ✅ Content validation (empty checks, length limits)
- ✅ Toast notification logic (creation, styling, auto-remove)

### E2E Tests (Manual Checklist)

- Homepage & Feed (loading, responsiveness)
- Authentication (admin, guest)
- Creating Blurts (basic, hashtags, mentions, media)
- Replies (creating, guest, private)
- Reactions (add, remove, multiple users)
- Edit functionality (15min window, cancel)
- Delete functionality (confirm, cascade)
- Pin functionality (pin, unpin, multiple)
- Hashtag navigation
- Real-time updates (SSE, fallback)
- Character counter
- Media preview
- Form validation
- Error handling
- Accessibility (keyboard, screen reader, contrast)
- Performance (load time, memory)
- Cross-browser (Chrome, Firefox, Safari, Mobile)
- Edge cases (empty states, long content, special chars)
- Security (XSS, CSRF, authentication)

## 🧪 Test Framework Features

Our custom pure-JS test framework includes:

- `describe()` - Group related tests
- `it()` - Individual test cases
- `Assert.assertEqual()` - Value equality
- `Assert.assertTrue()` - Boolean assertions
- `Assert.assertExists()` - Existence checks
- `Assert.assertNull()` - Null checks
- `Assert.assertContains()` - Substring/array contains
- Color-coded console output
- Summary statistics
- No external dependencies

## 📝 Writing Tests

Example test:

```javascript
function registerMyTests(framework) {
    const { describe } = framework;
    const { assertEqual, assertExists } = Assert;

    describe('My Feature', (it) => {
        it('should do something', () => {
            const element = document.getElementById('test');
            assertExists(element, 'Element should exist');
            assertEqual(element.textContent, 'Hello', 'Text should match');
        });
    });
}

// Register in test-runner.html
registerMyTests(framework);
```

## 🌐 Browser Support

Tests run in all modern browsers:
- Chrome/Edge (Chromium)
- Firefox
- Safari
- Mobile browsers

## 🔍 Debugging

Open browser DevTools:
- Console tab shows detailed test output
- Network tab for API request inspection
- Elements tab for DOM inspection during tests

## 🎨 Test Runner UI

Beautiful, responsive test interface with:
- One-click test execution
- Color-coded results (green = pass, red = fail)
- Live console output
- Summary statistics dashboard
- Dark theme console

## 🚫 What We Don't Use

- ❌ npm packages
- ❌ Jest/Vitest/Mocha
- ❌ Webpack/Vite/bundlers
- ❌ Playwright/Cypress
- ❌ External test libraries
- ❌ Node.js runtime

## ✨ What We Do Use

- ✅ Pure JavaScript (ES6+)
- ✅ Native browser APIs
- ✅ HTML/CSS for test UI
- ✅ Manual testing checklists
- ✅ Human intelligence for E2E

## 📊 Results

Run tests and see results in real-time:
- Total tests run
- Passed count (green)
- Failed count (red)
- Success rate percentage

All results displayed in a beautiful dashboard with no dependencies!
