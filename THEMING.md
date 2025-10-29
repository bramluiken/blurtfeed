# BlurtFeed Theming Guide

BlurtFeed uses CSS custom properties (variables) for easy customization without touching the core styles.

## Quick Start

Create a `custom.css` file and override any of the CSS variables:

```css
/* custom.css */
:root {
  --color-accent: #e74c3c;           /* Red accent color */
  --font-family-base: "Georgia", serif;  /* Different font */
  --border-radius: 16px;              /* More rounded corners */
}
```

Then include it after the main stylesheet:

```html
<link rel="stylesheet" href="/style.css">
<link rel="stylesheet" href="/custom.css">
```

## Available CSS Variables

### Colors

```css
/* Light mode colors */
--color-bg-primary: #ffffff;      /* Main background */
--color-bg-secondary: #f5f5f5;    /* Card backgrounds */
--color-bg-tertiary: #e8e8e8;     /* Hover states */
--color-text-primary: #1a1a1a;    /* Main text */
--color-text-secondary: #666666;  /* Secondary text */
--color-accent: #007bff;          /* Links, buttons */
--color-accent-hover: #0056b3;    /* Hover state */
--color-success: #28a745;         /* Success messages */
--color-danger: #dc3545;          /* Delete, errors */
--color-warning: #ffc107;         /* Warnings */
--color-border: #dee2e6;          /* Borders */
```

Dark mode versions are automatically applied via `@media (prefers-color-scheme: dark)`.

### Typography

```css
--font-family-base: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, ...;
--font-family-mono: "SF Mono", Monaco, Consolas, monospace;
--font-size-base: 16px;
--line-height-base: 1.5;
```

### Spacing

```css
--spacing-xs: 0.25rem;  /* 4px */
--spacing-sm: 0.5rem;   /* 8px */
--spacing-md: 1rem;     /* 16px */
--spacing-lg: 1.5rem;   /* 24px */
--spacing-xl: 2rem;     /* 32px */
```

### Layout

```css
--max-width-content: 800px;              /* Maximum content width */
--border-radius: 8px;                    /* Border radius */
--box-shadow: 0 1px 3px rgba(0,0,0,0.1);
--box-shadow-hover: 0 4px 12px rgba(0,0,0,0.15);
```

## Example Themes

### Minimalist Theme

```css
:root {
  --color-accent: #000000;
  --color-accent-hover: #333333;
  --border-radius: 0;
  --box-shadow: none;
  --box-shadow-hover: none;
  --font-family-base: "Helvetica Neue", Arial, sans-serif;
}
```

### Warm Theme

```css
:root {
  --color-bg-primary: #fef6e4;
  --color-bg-secondary: #f3d2c1;
  --color-accent: #d4511e;
  --color-accent-hover: #a63d17;
  --color-text-primary: #3d1e08;
  --border-radius: 12px;
}
```

### High Contrast Theme

```css
:root {
  --color-bg-primary: #ffffff;
  --color-bg-secondary: #f0f0f0;
  --color-text-primary: #000000;
  --color-accent: #0000ee;
  --color-border: #000000;
  --box-shadow: 0 0 0 2px #000000;
}
```

### Retro Theme

```css
:root {
  --color-bg-primary: #fdf6e3;
  --color-bg-secondary: #eee8d5;
  --color-accent: #268bd2;
  --color-text-primary: #073642;
  --font-family-base: "Courier New", monospace;
  --font-family-mono: "Courier New", monospace;
  --border-radius: 0;
}
```

## Per-Instance Customization

For multi-tenant setups, you can generate custom CSS per instance:

### PHP Example

```php
// custom-theme.php
header('Content-Type: text/css');

$theme = $_GET['theme'] ?? 'default';

$themes = [
    'blue' => ['accent' => '#007bff'],
    'green' => ['accent' => '#28a745'],
    'purple' => ['accent' => '#6f42c1'],
];

$colors = $themes[$theme] ?? $themes['default'];
?>

:root {
    --color-accent: <?= $colors['accent'] ?>;
    --color-accent-hover: <?= darken($colors['accent'], 20) ?>;
}
```

Then include: `<link rel="stylesheet" href="/custom-theme.php?theme=purple">`

## Component-Specific Styling

### Post Cards

```css
.post-card {
  background: var(--color-bg-secondary);
  border-radius: var(--border-radius);
  padding: var(--spacing-lg);
}
```

Override with:

```css
.post-card {
  border: 2px solid var(--color-border);
  padding: var(--spacing-xl);
}
```

### Buttons

```css
.btn {
  background: var(--color-accent);
  color: white;
  border-radius: var(--border-radius);
}
```

### Badges

```css
.badge {
  background: var(--color-accent);
  color: white;
  border-radius: 12px;
}
```

## Best Practices

1. **Always use CSS variables** - Don't hardcode colors/sizes
2. **Test dark mode** - Ensure your theme works in both light and dark
3. **Check contrast** - Use tools like WebAIM Contrast Checker
4. **Mobile-first** - Test on small screens
5. **Don't override HTML structure** - Only style, don't restructure

## Admin Panel Integration

You can create an admin panel to customize themes:

```php
// In admin panel
<form method="post" action="/admin/theme">
    <label>Accent Color: <input type="color" name="accent" value="#007bff"></label>
    <label>Border Radius: <input type="range" name="radius" min="0" max="32" value="8">px</label>
    <button type="submit">Save Theme</button>
</form>
```

Save to `public/custom.css` dynamically.

## Utility Classes

BlurtFeed includes utility classes that respect theme variables:

```css
.text-primary { color: var(--color-text-primary); }
.text-secondary { color: var(--color-text-secondary); }
.bg-primary { background: var(--color-bg-primary); }
.bg-secondary { background: var(--color-bg-secondary); }
.mt-md { margin-top: var(--spacing-md); }
.p-lg { padding: var(--spacing-lg); }
```

## Performance

CSS variables are highly performant:
- No JavaScript needed for basic theming
- Changes apply instantly without page reload
- Minimal CSS file size
- Browser caching works perfectly

## Browser Support

CSS variables work in all modern browsers:
- Chrome 49+
- Firefox 31+
- Safari 9.1+
- Edge 15+

For legacy browsers, provide fallbacks:

```css
.btn {
  background: #007bff; /* fallback */
  background: var(--color-accent);
}
```
