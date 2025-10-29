/**
 * Pure JavaScript Test Framework
 * Zero dependencies - runs in browser
 */

class TestFramework {
    constructor() {
        this.tests = [];
        this.results = {
            passed: 0,
            failed: 0,
            total: 0
        };
    }

    describe(description, testFn) {
        const suite = {
            description,
            tests: []
        };

        const it = (testName, testBody) => {
            suite.tests.push({ name: testName, body: testBody });
        };

        // Call testFn with 'it' function
        testFn(it);

        // Push suite to tests array
        this.tests.push(suite);

        // Return this for chaining
        return this;
    }

    async run() {
        console.log('%c🧪 Running Tests...', 'font-weight: bold; font-size: 16px;');
        this.results = { passed: 0, failed: 0, total: 0 };

        for (const suite of this.tests) {
            console.log(`\n%c${suite.description}`, 'font-weight: bold; color: #0066cc;');

            for (const test of suite.tests) {
                this.results.total++;

                try {
                    await test.body();
                    this.results.passed++;
                    console.log(`  %c✓ ${test.name}`, 'color: #00aa00;');
                } catch (error) {
                    this.results.failed++;
                    console.log(`  %c✗ ${test.name}`, 'color: #cc0000;');
                    console.log(`    %cError: ${error.message}`, 'color: #cc0000; margin-left: 20px;');
                    if (error.stack) {
                        console.log(`    %c${error.stack}`, 'color: #999; font-size: 10px;');
                    }
                }
            }
        }

        this.printSummary();
        return this.results;
    }

    printSummary() {
        console.log('\n%c═══════════════════════════════════════', 'color: #666;');
        console.log('%c Summary', 'font-weight: bold; font-size: 14px;');
        console.log(`%c Total Tests: ${this.results.total}`, 'font-weight: bold;');
        console.log(`%c Passed: ${this.results.passed}`, 'color: #00aa00; font-weight: bold;');
        console.log(`%c Failed: ${this.results.failed}`, 'color: #cc0000; font-weight: bold;');

        const percentage = this.results.total > 0
            ? Math.round((this.results.passed / this.results.total) * 100)
            : 0;
        console.log(`%c Success Rate: ${percentage}%`, `font-weight: bold; color: ${percentage === 100 ? '#00aa00' : '#cc8800'};`);
        console.log('%c═══════════════════════════════════════', 'color: #666;');
    }
}

// Assertion helpers
class Assert {
    static assertTrue(condition, message = 'Expected condition to be true') {
        if (!condition) {
            throw new Error(message);
        }
    }

    static assertFalse(condition, message = 'Expected condition to be false') {
        if (condition) {
            throw new Error(message);
        }
    }

    static assertEqual(actual, expected, message) {
        if (actual !== expected) {
            const msg = message || `Expected ${JSON.stringify(expected)}, but got ${JSON.stringify(actual)}`;
            throw new Error(msg);
        }
    }

    static assertNotEqual(actual, expected, message) {
        if (actual === expected) {
            const msg = message || `Expected values to be different, but both were ${JSON.stringify(actual)}`;
            throw new Error(msg);
        }
    }

    static assertExists(value, message = 'Expected value to exist') {
        if (value === null || value === undefined) {
            throw new Error(message);
        }
    }

    static assertNull(value, message = 'Expected value to be null') {
        if (value !== null) {
            throw new Error(message);
        }
    }

    static assertContains(haystack, needle, message) {
        const found = typeof haystack === 'string'
            ? haystack.includes(needle)
            : Array.from(haystack).includes(needle);

        if (!found) {
            const msg = message || `Expected to find "${needle}" in "${haystack}"`;
            throw new Error(msg);
        }
    }

    static assertThrows(fn, message = 'Expected function to throw') {
        let threw = false;
        try {
            fn();
        } catch (e) {
            threw = true;
        }
        if (!threw) {
            throw new Error(message);
        }
    }

    static async assertRejects(promise, message = 'Expected promise to reject') {
        let rejected = false;
        try {
            await promise;
        } catch (e) {
            rejected = true;
        }
        if (!rejected) {
            throw new Error(message);
        }
    }
}

// Export for use
window.TestFramework = TestFramework;
window.Assert = Assert;
