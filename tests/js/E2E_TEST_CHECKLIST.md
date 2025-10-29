# BlurtFeed E2E Test Checklist

Manual end-to-end testing checklist for BlurtFeed frontend functionality.

## Test Environment
- **URL**: https://bramluiken.nl
- **Browsers to test**: Chrome, Firefox, Safari, Mobile Chrome, Mobile Safari

---

## 1. Homepage & Feed

### Loading
- [ ] Homepage loads without errors
- [ ] CSS styles load correctly
- [ ] JavaScript (app.js) loads without errors
- [ ] Feed displays existing blurts
- [ ] Post cards render with correct structure
- [ ] Avatars display correctly
- [ ] Timestamps are readable

### Responsiveness
- [ ] Layout adapts to mobile viewport
- [ ] Text is readable on small screens
- [ ] Buttons are tappable on mobile
- [ ] Images scale correctly

---

## 2. Authentication (Admin User)

### Login Status
- [ ] Logged-in admin sees compose form
- [ ] Admin badge displays correctly
- [ ] Verified badge displays correctly
- [ ] Admin-only actions are visible (edit, delete, pin)

### Guest User
- [ ] Guest reply form appears with name/email fields
- [ ] Guest can see public content
- [ ] Private replies are hidden from guests

---

## 3. Creating Blurts

### Basic Creation
- [ ] Click in compose textarea
- [ ] Type content (under 5000 characters)
- [ ] Character counter updates as typing
- [ ] Submit form
- [ ] Page reloads with new blurt at top
- [ ] New blurt displays correctly

### With Hashtags
- [ ] Create blurt with `#hashtag`
- [ ] Hashtag is clickable after post
- [ ] Clicking hashtag filters feed
- [ ] Hashtag appears in hashtag list

### With Mentions
- [ ] Create blurt with `@username` (existing verified user)
- [ ] Mentioned user receives notification
- [ ] Mention is clickable

### With Media
- [ ] Upload image (JPG, PNG)
- [ ] Image preview appears before submit
- [ ] Image displays in posted blurt
- [ ] Image is properly sized/cropped
- [ ] Click image to view full size

### Edge Cases
- [ ] Submit empty form (should fail validation)
- [ ] Submit form over 5000 characters (should be blocked)
- [ ] Submit form without CSRF token (should fail)
- [ ] Network error handling (disconnect during submit)

---

## 4. Replies

### Creating Replies
- [ ] Click "Reply" button on a blurt
- [ ] Reply form appears
- [ ] Type reply (under 2000 characters)
- [ ] Character counter updates
- [ ] Submit reply
- [ ] Page reloads
- [ ] Reply appears under original blurt
- [ ] Reply count updates

### Guest Replies
- [ ] Log out
- [ ] Click "Reply" button
- [ ] Enter name and email
- [ ] Submit reply
- [ ] Receive verification email
- [ ] Click verification link
- [ ] Reply is published

### Private Replies (Admin only)
- [ ] Check "Private" checkbox
- [ ] Submit reply
- [ ] Only admin can see private reply
- [ ] Guest cannot see private reply

### Reply Actions
- [ ] Edit reply (within 15 minutes)
- [ ] Delete reply
- [ ] React to reply

---

## 5. Reactions

### Adding Reactions
- [ ] Click heart icon (❤️) on blurt
- [ ] Count increases by 1
- [ ] Icon highlights/changes color
- [ ] Reaction saves to database

### Removing Reactions
- [ ] Click heart icon again
- [ ] Count decreases by 1
- [ ] Highlight removed
- [ ] Reaction removed from database

### Multiple Users
- [ ] User A reacts to blurt
- [ ] User B reacts to same blurt
- [ ] Count shows 2
- [ ] Both users see their reaction highlighted

---

## 6. Edit Functionality

### Editing Blurts
- [ ] Click "Edit" button on own blurt
- [ ] Edit form appears in-place
- [ ] Current content pre-filled
- [ ] Modify content
- [ ] Click "Save"
- [ ] Content updates
- [ ] "(edited)" label appears
- [ ] Edit history saved

### Edit Window
- [ ] Can edit within 15 minutes
- [ ] Cannot edit after 15 minutes
- [ ] Edit button hidden/disabled after window

### Cancel Edit
- [ ] Click "Edit"
- [ ] Click "Cancel"
- [ ] Form disappears
- [ ] Original content restored

---

## 7. Delete Functionality

### Deleting Blurts
- [ ] Click "Delete" button
- [ ] Confirmation dialog appears
- [ ] Click "Cancel" - nothing happens
- [ ] Click "Delete" again
- [ ] Click "OK"
- [ ] Blurt removed from feed instantly
- [ ] Blurt removed from database
- [ ] Associated replies removed

### Deleting Replies
- [ ] Click "Delete" on reply
- [ ] Confirmation appears
- [ ] Confirm deletion
- [ ] Reply removed from page
- [ ] Reply count decreases

---

## 8. Pin Functionality

### Pinning Blurts
- [ ] Click "Pin" button on blurt
- [ ] Blurt moves to top of feed
- [ ] Pin icon/indicator appears
- [ ] Pinned blurt stays at top when scrolling

### Unpinning
- [ ] Click "Unpin" button
- [ ] Blurt returns to chronological position
- [ ] Pin indicator removed

### Multiple Pins
- [ ] Pin multiple blurts
- [ ] All pinned blurts at top
- [ ] Sorted by pin date (most recent first)

---

## 9. Hashtag Navigation

### Clicking Hashtags
- [ ] Click hashtag in blurt content
- [ ] Feed filters to show only posts with that hashtag
- [ ] URL updates with `?hashtag=tagname`
- [ ] Page title updates
- [ ] "Back to feed" or clear filter option

### Hashtag Feed
- [ ] Shows all blurts with hashtag
- [ ] Shows replies with hashtag
- [ ] Properly formatted
- [ ] Can interact (reply, react) from hashtag view

---

## 10. Real-time Updates (SSE)

### EventSource Connection
- [ ] Open browser console
- [ ] Check for SSE connection to `/stream`
- [ ] No connection errors

### New Blurt Notification
- [ ] User A posts blurt
- [ ] User B (on feed page) sees toast notification
- [ ] Toast says "New blurt posted"
- [ ] Toast auto-dismisses after 3 seconds

### New Reply Notification
- [ ] User A replies to blurt
- [ ] User B sees "New reply" notification

### Fallback (no SSE support)
- [ ] Test in browser without SSE support (or simulate)
- [ ] Polling every 30 seconds works
- [ ] No JavaScript errors

---

## 11. Character Counter

### Real-time Counting
- [ ] Type in textarea
- [ ] Counter updates on each keystroke
- [ ] Shows current/max (e.g., "42 / 5000")

### Color Changes
- [ ] Normal color when under limit
- [ ] Warning color near limit (optional)
- [ ] Error color at limit

### Limit Enforcement
- [ ] Cannot type beyond maxlength
- [ ] Paste truncated if over limit

---

## 12. Media Preview

### Image Preview
- [ ] Select image file
- [ ] Preview thumbnail appears immediately
- [ ] Preview shows correct image
- [ ] Multiple images show multiple previews

### File Type Validation
- [ ] Try to upload .txt file
- [ ] File rejected or filtered out
- [ ] Only image types accepted

---

## 13. Form Validation

### Required Fields
- [ ] Try to submit empty compose form
- [ ] HTML5 validation message appears
- [ ] Form does not submit

### CSRF Protection
- [ ] Remove CSRF token from form (dev tools)
- [ ] Try to submit
- [ ] Server rejects with 403 or error message

### Content Length
- [ ] Paste 6000 characters in blurt form
- [ ] Only 5000 characters accepted
- [ ] Validation error if bypassed

---

## 14. Error Handling

### Network Errors
- [ ] Disconnect internet
- [ ] Try to submit form
- [ ] User-friendly error message appears
- [ ] "Failed to submit. Please try again."

### Server Errors
- [ ] Cause 500 error (corrupt data, etc.)
- [ ] Error message displayed
- [ ] No white screen / stack trace visible

### Invalid Responses
- [ ] Mock invalid JSON response
- [ ] JavaScript catches error gracefully
- [ ] User informed

---

## 15. Accessibility

### Keyboard Navigation
- [ ] Tab through interactive elements
- [ ] All buttons/links focusable
- [ ] Focus indicator visible
- [ ] Enter key submits forms
- [ ] Escape key closes modals/forms

### Screen Reader
- [ ] Test with VoiceOver (macOS) or NVDA (Windows)
- [ ] Alt text on images
- [ ] Form labels associated correctly
- [ ] Buttons have descriptive text

### Color Contrast
- [ ] Text readable on backgrounds
- [ ] Meets WCAG AA standards
- [ ] Links distinguishable

---

## 16. Performance

### Load Time
- [ ] Homepage loads in under 2 seconds
- [ ] JavaScript executes quickly
- [ ] No render-blocking resources

### Interactions
- [ ] Button clicks respond instantly
- [ ] Form submissions under 500ms (network dependent)
- [ ] Smooth scrolling

### Memory
- [ ] Open developer tools > Performance
- [ ] Monitor for memory leaks
- [ ] EventSource connections cleaned up properly

---

## 17. Cross-Browser Compatibility

### Chrome
- [ ] All features work
- [ ] No console errors

### Firefox
- [ ] All features work
- [ ] No console errors

### Safari
- [ ] All features work
- [ ] SSE works correctly
- [ ] No console errors

### Mobile Chrome
- [ ] Touch interactions work
- [ ] Forms usable on mobile
- [ ] No horizontal scrolling

### Mobile Safari
- [ ] iOS-specific issues checked
- [ ] Touch targets large enough
- [ ] Keyboard doesn't cover inputs

---

## 18. Edge Cases

### Empty States
- [ ] New user with no blurts
- [ ] Feed shows "No posts yet" message
- [ ] Hashtag with no posts

### Long Content
- [ ] Create blurt with max characters (5000)
- [ ] Content displays correctly
- [ ] No layout breaking

### Special Characters
- [ ] Post with emojis 🎉✨
- [ ] Post with quotes "test"
- [ ] Post with apostrophes (Bram's)
- [ ] Post with HTML `<script>alert('xss')</script>`
- [ ] Content escaped/sanitized

### Rapid Interactions
- [ ] Click reaction button rapidly
- [ ] Only one request sent (debounced)
- [ ] No duplicate reactions

---

## 19. Notifications

### Notification Badge
- [ ] Unread notifications show count
- [ ] Badge updates in real-time (SSE)
- [ ] Clicking badge shows notifications

### Notification Types
- [ ] Mention notification
- [ ] Reply notification
- [ ] Reaction notification (optional)

### Mark as Read
- [ ] View notification
- [ ] Notification marked as read
- [ ] Badge count decreases

---

## 20. Security

### XSS Prevention
- [ ] Try to post `<script>alert('xss')</script>`
- [ ] Script doesn't execute
- [ ] Content escaped

### CSRF Protection
- [ ] All POST requests include CSRF token
- [ ] Requests without token rejected

### Authentication
- [ ] Protected actions require login
- [ ] Guest cannot access admin functions
- [ ] Session persists correctly

---

## Test Completion

**Date Tested**: _______________
**Tester Name**: _______________
**Browser/Device**: _______________
**Pass Rate**: _____ / _____ (___%)

### Summary Notes:
