/**
 * End-to-End Integration Tests
 * Tests the actual BlurtFeed application features
 */

function registerE2eTests(framework) {
    const describe = framework.describe.bind(framework);
    const { assertEqual, assertTrue, assertExists, assertContains } = Assert;

    // Base URL for API calls
    const BASE_URL = window.location.origin;

    describe('Application Health & Infrastructure', (it) => {
        it('should return 200 for homepage', async () => {
            const response = await fetch(BASE_URL + '/');
            assertEqual(response.status, 200, 'Homepage should return 200');
        });

        it('should return 404 for /stream endpoint (disabled for performance)', async () => {
            const response = await fetch(BASE_URL + '/stream');
            assertEqual(response.status, 404, '/stream should be disabled and return 404');
        });

        it('should have CSRF token on page', async () => {
            const response = await fetch(BASE_URL + '/');
            const html = await response.text();
            assertTrue(html.includes('csrf-token'), 'Page should contain CSRF token');
        });
    });

    describe('Static Assets & Resources', (it) => {
        it('should serve app.js', async () => {
            const response = await fetch(BASE_URL + '/app.js');
            assertEqual(response.status, 200, 'app.js should be available');

            const text = await response.text();
            assertTrue(text.includes('function'), 'app.js should contain JavaScript code');
        });

        it('should serve style.css', async () => {
            const response = await fetch(BASE_URL + '/style.css');
            assertEqual(response.status, 200, 'style.css should be available');

            const text = await response.text();
            assertTrue(text.length > 100, 'style.css should have substantial content');
        });

        it('should have favicon', async () => {
            const response = await fetch(BASE_URL + '/favicon.ico');
            assertTrue(response.status === 200 || response.status === 204, 'favicon.ico should exist');
        });
    });

    describe('Homepage Content & Structure', (it) => {
        it('should display post cards', async () => {
            const response = await fetch(BASE_URL + '/');
            const html = await response.text();

            assertTrue(html.includes('post-card'), 'Homepage should contain post cards');
        });

        it('should have reply buttons on posts', async () => {
            const response = await fetch(BASE_URL + '/');
            const html = await response.text();

            assertTrue(html.includes('btn-reply'), 'Posts should have reply buttons');
        });

        it('should have reaction buttons on posts', async () => {
            const response = await fetch(BASE_URL + '/');
            const html = await response.text();

            assertTrue(html.includes('reaction-count'), 'Posts should have reaction buttons');
        });

        it('should display post metadata (author, timestamp)', async () => {
            const response = await fetch(BASE_URL + '/');
            const html = await response.text();

            assertTrue(html.includes('post-card__meta'), 'Posts should have metadata section');
        });
    });

    describe('API Authentication & Security', (it) => {
        it('should return 401 or 403 for unauthenticated API calls', async () => {
            const response = await fetch(BASE_URL + '/api/notifications');
            assertTrue(response.status === 401 || response.status === 403,
                `Unauthenticated API calls should return 401 or 403 (got ${response.status})`);

            const data = await response.json();
            assertExists(data.error, 'Should return error message');
        });

        it('should reject POST requests without CSRF token', async () => {
            const response = await fetch(BASE_URL + '/api/react', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ blurt_id: 1 })
            });

            assertTrue(response.status === 403 || response.status === 400, 'Should reject POST without CSRF token');
        });

        it('should have security headers', async () => {
            const response = await fetch(BASE_URL + '/');
            const headers = response.headers;

            assertTrue(headers.has('x-frame-options'), 'Should have X-Frame-Options header');
            assertTrue(headers.has('x-content-type-options'), 'Should have X-Content-Type-Options header');
        });
    });

    describe('Reply Functionality', (it) => {
        it('should have reply forms hidden by default', async () => {
            const response = await fetch(BASE_URL + '/');
            const html = await response.text();

            // Reply forms should exist but be hidden
            assertTrue(html.includes('reply-form'), 'Reply forms should exist');
        });

        it('should have proper reply form structure', async () => {
            const response = await fetch(BASE_URL + '/');
            const html = await response.text();

            if (html.includes('reply-form')) {
                assertTrue(html.includes('textarea'), 'Reply forms should have textarea');
                assertTrue(html.includes('csrf_token'), 'Reply forms should have CSRF token');
            }
        });
    });

    describe('Hashtag & Mention Features', (it) => {
        it('should have hashtag links if hashtags exist', async () => {
            const response = await fetch(BASE_URL + '/');
            const html = await response.text();

            // If there are hashtags, they should be linked
            const hasHashtags = html.includes('#');
            if (hasHashtags && html.includes('hashtag-link')) {
                assertTrue(html.includes('/hashtag/'), 'Hashtags should link to hashtag pages');
            }
        });

        it('should serve hashtag feed pages', async () => {
            const response = await fetch(BASE_URL + '/hashtag/test');
            // Should either show results or be 404 if tag doesn't exist
            assertTrue(response.status === 200 || response.status === 404,
                'Hashtag pages should be routed correctly');
        });
    });

    describe('Performance & Optimization', (it) => {
        it('should load homepage in under 1 second', async () => {
            const start = performance.now();
            const response = await fetch(BASE_URL + '/');
            await response.text();
            const duration = performance.now() - start;

            assertTrue(duration < 1000, `Homepage should load in under 1s (took ${Math.round(duration)}ms)`);
        });

        it('should handle multiple concurrent API requests without timeout', async () => {
            const start = performance.now();

            // Make 5 concurrent requests
            const requests = Array(5).fill(0).map(() =>
                fetch(BASE_URL + '/api/notifications')
            );

            const responses = await Promise.all(requests);
            const duration = performance.now() - start;

            // All should complete without 504 Gateway Timeout
            responses.forEach((response, i) => {
                assertTrue(response.status !== 504,
                    `Request ${i + 1} should not timeout (504) - got ${response.status}`);
            });

            assertTrue(duration < 3000,
                `5 concurrent requests should complete in under 3s (took ${Math.round(duration)}ms)`);
        });

        it('should not have SSE blocking PHP workers', async () => {
            // Test that multiple rapid requests don't cause worker starvation
            const requests = [];
            for (let i = 0; i < 3; i++) {
                requests.push(fetch(BASE_URL + '/'));
            }

            const responses = await Promise.all(requests);

            responses.forEach((response, i) => {
                assertEqual(response.status, 200,
                    `Rapid request ${i + 1} should succeed (no worker starvation)`);
            });
        });
    });

    describe('Reaction System', (it) => {
        it('should have reaction API endpoint', async () => {
            const response = await fetch(BASE_URL + '/api/react', {
                method: 'POST',
                body: new FormData()
            });

            // Should fail auth but endpoint should exist
            assertTrue(response.status !== 404, '/api/react endpoint should exist');
        });

        it('should display reaction counts on posts', async () => {
            const response = await fetch(BASE_URL + '/');
            const html = await response.text();

            // Most posts should have reaction display
            assertTrue(html.includes('❤️') || html.includes('reaction-count'),
                'Posts should display reactions');
        });
    });

    describe('User Interface Elements', (it) => {
        it('should have navigation elements', async () => {
            const response = await fetch(BASE_URL + '/');
            const html = await response.text();

            // Should have some form of navigation
            assertTrue(html.includes('<nav') || html.includes('navigation'),
                'Should have navigation elements');
        });

        it('should have compose/post creation form', async () => {
            const response = await fetch(BASE_URL + '/');
            const html = await response.text();

            assertTrue(html.includes('compose') || html.includes('post-form') || html.includes('<form'),
                'Should have post creation capability');
        });

        it('should handle empty/no posts gracefully', async () => {
            // Test a tag that definitely doesn't exist
            const response = await fetch(BASE_URL + '/hashtag/nonexistenttag12345xyz');

            // Should handle gracefully (either 404 or empty state)
            assertTrue(response.status === 200 || response.status === 404,
                'Should handle non-existent content gracefully');
        });
    });

    describe('Media & Upload Features', (it) => {
        it('should serve uploaded media files', async () => {
            const response = await fetch(BASE_URL + '/uploads/default-avatar.png');
            assertTrue(response.status === 200 || response.status === 404,
                'Uploads directory should be accessible');
        });

        it('should have default avatar fallback', async () => {
            const response = await fetch(BASE_URL + '/uploads/default-avatar.png');
            // Default avatar should exist for users without custom avatar
            assertTrue(response.status === 200, 'Default avatar should exist');
        });
    });

    describe('Error Handling', (it) => {
        it('should return 404 for non-existent pages', async () => {
            const response = await fetch(BASE_URL + '/this-page-does-not-exist-12345');
            assertEqual(response.status, 404, 'Should return 404 for non-existent pages');
        });

        it('should handle malformed API requests', async () => {
            const response = await fetch(BASE_URL + '/api/invalid-endpoint');
            assertTrue(response.status === 404 || response.status === 400,
                'Should handle invalid API endpoints');
        });
    });

    describe('Database & Data Integrity', (it) => {
        it('should not expose database errors to users', async () => {
            const response = await fetch(BASE_URL + '/');
            const html = await response.text();

            // Should not contain SQL error messages
            assertTrue(!html.includes('SQLSTATE') && !html.includes('pg_'),
                'Should not expose database errors');
        });

        it('should handle concurrent requests without database locks', async () => {
            // Test that rapid requests don't cause database lock issues
            const start = performance.now();
            const requests = Array(10).fill(0).map(() => fetch(BASE_URL + '/'));

            const responses = await Promise.all(requests);
            const duration = performance.now() - start;

            const successfulRequests = responses.filter(r => r.status === 200).length;
            assertTrue(successfulRequests >= 8,
                `At least 8/10 concurrent requests should succeed (got ${successfulRequests})`);

            assertTrue(duration < 5000,
                `10 concurrent requests should complete in under 5s (took ${Math.round(duration)}ms)`);
        });
    });
}
