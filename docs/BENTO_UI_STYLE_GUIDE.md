# Bento UI Style Guide

## 🎨 Design System

### Color Palette

#### Primary Colors
- **Primary Blue**: `#3b82f6` - Main action buttons, links, active states
- **Primary Hover**: `#2563eb` - Hover state for primary elements
- **Primary Light**: `#dbeafe` - Backgrounds, highlights

#### Secondary Colors
- **Secondary Purple**: `#6366f1` - Alternative actions
- **Secondary Hover**: `#4f46e5`
- **Secondary Light**: `#e0e7ff`

#### Semantic Colors
- **Success Green**: `#10b981` - Success messages, positive actions
- **Danger Red**: `#ef4444` - Errors, delete actions
- **Warning Orange**: `#f59e0b` - Warnings, caution states
- **Info Cyan**: `#06b6d4` - Information, neutral actions

#### Neutral Colors
- **Background**: `#fafafa` - Page background
- **Surface**: `#ffffff` - Card backgrounds
- **Border**: `#e5e7eb` - Borders, dividers
- **Text Primary**: `#111827` - Main text
- **Text Secondary**: `#6b7280` - Secondary text
- **Text Muted**: `#9ca3af` - Disabled, placeholder text

### Typography

**Font Family**: Inter (Google Fonts)
```css
font-family: 'Inter', 'SF Pro Display', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
```

**Font Weights**:
- Regular: 400
- Medium: 500
- Semibold: 600
- Bold: 700

**Font Sizes**:
- Small: 0.75rem (12px)
- Base: 0.875rem (14px)
- Medium: 1rem (16px)
- Large: 1.125rem (18px)
- XL: 1.25rem (20px)
- 2XL: 2rem (32px)

### Spacing

Based on 0.25rem (4px) increments:
- xs: 0.25rem (4px)
- sm: 0.5rem (8px)
- md: 0.75rem (12px)
- lg: 1rem (16px)
- xl: 1.5rem (24px)
- 2xl: 2rem (32px)

### Border Radius

- Small: 0.375rem (6px)
- Default: 0.5rem (8px)
- Medium: 0.75rem (12px)
- Large: 1rem (16px)
- XL: 1.5rem (24px)

### Shadows

```css
/* Small */
box-shadow: 0 1px 2px 0 rgb(0 0 0 / 0.05);

/* Default */
box-shadow: 0 1px 3px 0 rgb(0 0 0 / 0.1), 0 1px 2px -1px rgb(0 0 0 / 0.1);

/* Medium */
box-shadow: 0 4px 6px -1px rgb(0 0 0 / 0.1), 0 2px 4px -2px rgb(0 0 0 / 0.1);

/* Large */
box-shadow: 0 10px 15px -3px rgb(0 0 0 / 0.1), 0 4px 6px -4px rgb(0 0 0 / 0.1);

/* XL */
box-shadow: 0 20px 25px -5px rgb(0 0 0 / 0.1), 0 8px 10px -6px rgb(0 0 0 / 0.1);
```

## 🧩 Components

### Buttons

#### Primary Button
```html
<button class="btn primary">
    <i class="fas fa-plus"></i>
    Primary Action
</button>
```
**Use for**: Main actions, form submissions, important CTAs

#### Secondary Button
```html
<button class="btn secondary">
    <i class="fas fa-edit"></i>
    Secondary Action
</button>
```
**Use for**: Secondary actions, cancel buttons, alternative options

#### Success Button
```html
<button class="btn success">
    <i class="fas fa-check"></i>
    Success Action
</button>
```
**Use for**: Confirmations, approvals, positive actions

#### Danger Button
```html
<button class="btn danger">
    <i class="fas fa-trash"></i>
    Delete
</button>
```
**Use for**: Destructive actions, deletions, critical warnings

#### Warning Button
```html
<button class="btn warning">
    <i class="fas fa-exclamation-triangle"></i>
    Warning Action
</button>
```
**Use for**: Caution actions, temporary states

#### Info Button
```html
<button class="btn info">
    <i class="fas fa-info-circle"></i>
    Info Action
</button>
```
**Use for**: Information, help, neutral actions

#### Button Sizes
```html
<button class="btn primary sm">Small</button>
<button class="btn primary">Default</button>
<button class="btn primary lg">Large</button>
```

### Cards

#### Basic Card
```html
<div class="table-card">
    <a href="#">
        <div class="card-icon">
            <i class="fas fa-user"></i>
        </div>
        <h3>Card Title</h3>
        <p>Card description text</p>
    </a>
</div>
```

#### Content Card
```html
<div class="content">
    <!-- Card content here -->
</div>
```

### Forms

#### Form Container
```html
<div class="form-container">
    <div class="form-header">
        <h3>Form Title</h3>
    </div>
    <form class="data-form">
        <!-- Form fields -->
    </form>
</div>
```

#### Form Field
```html
<div class="form-row">
    <label for="field">
        Field Label
        <span class="required">*</span>
    </label>
    <input type="text" id="field" name="field" required>
    <small class="field-help">Helper text</small>
</div>
```

### Tables

```html
<div class="table-container">
    <table class="grid">
        <thead>
            <tr>
                <th>Column 1</th>
                <th>Column 2</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Data 1</td>
                <td>Data 2</td>
                <td class="actions">
                    <button class="btn secondary sm">Edit</button>
                    <button class="btn danger sm">Delete</button>
                </td>
            </tr>
        </tbody>
    </table>
</div>
```

### Alerts

```html
<!-- Success Alert -->
<div class="alert alert-success">
    <i class="fas fa-check-circle"></i>
    <span>Success message</span>
</div>

<!-- Error Alert -->
<div class="alert alert-error">
    <i class="fas fa-exclamation-triangle"></i>
    <span>Error message</span>
</div>

<!-- Warning Alert -->
<div class="alert alert-warning">
    <i class="fas fa-exclamation-circle"></i>
    <span>Warning message</span>
</div>

<!-- Info Alert -->
<div class="alert alert-info">
    <i class="fas fa-info-circle"></i>
    <span>Info message</span>
</div>
```

### Status Badges

```html
<span class="status-badge success">Active</span>
<span class="status-badge danger">Inactive</span>
<span class="status-badge warning">Pending</span>
```

### Modals

```html
<div id="myModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Modal Title</h3>
            <button class="modal-close" onclick="closeModal()">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="modal-body">
            <!-- Modal content -->
        </div>
        <div class="modal-footer">
            <button class="btn secondary">Cancel</button>
            <button class="btn primary">Confirm</button>
        </div>
    </div>
</div>
```

## 📱 Responsive Breakpoints

- **Desktop**: > 1024px
- **Tablet**: 768px - 1024px
- **Mobile**: < 768px
- **Small Mobile**: < 480px

## ✨ Animation Guidelines

### Transitions
- **Duration**: 0.2s - 0.3s
- **Easing**: `cubic-bezier(0.4, 0, 0.2, 1)`

### Hover Effects
- Buttons: Slight color change + subtle lift (translateY(-1px))
- Cards: Shadow increase + lift (translateY(-4px))
- Links: Color change only

### Focus States
- Border color change to primary
- Box shadow with primary color at 30% opacity
- No outline (use box-shadow instead)

## 🎯 Best Practices

### Do's ✅
- Use consistent spacing (multiples of 4px)
- Apply shadows to elevated elements (cards, modals, dropdowns)
- Use semantic colors for actions (success, danger, warning)
- Include icons with buttons for better UX
- Maintain proper contrast ratios (WCAG AA minimum)
- Use border-radius consistently
- Apply smooth transitions to interactive elements

### Don'ts ❌
- Don't mix different shadow styles
- Don't use too many colors in one view
- Don't forget hover/focus states
- Don't use hard borders without purpose
- Don't ignore mobile responsiveness
- Don't use animations longer than 0.3s
- Don't forget loading states

## 🔧 Customization

### Changing Primary Color
```css
:root {
  --bento-primary: #your-color;
  --bento-primary-hover: #your-darker-color;
  --bento-primary-light: #your-lighter-color;
}
```

### Changing Border Radius
```css
:root {
  --bento-radius: 0.5rem; /* Adjust as needed */
  --bento-radius-lg: 1rem;
}
```

### Changing Font
```css
:root {
  --bento-font-family: 'Your Font', sans-serif;
}
```

## 📚 Resources

- **Inter Font**: https://fonts.google.com/specimen/Inter
- **Font Awesome Icons**: https://fontawesome.com/icons
- **Color Palette Tool**: https://coolors.co
- **Shadow Generator**: https://shadows.brumm.af

## 🎨 Design Inspiration

The Bento UI design is inspired by:
- Apple's design language
- Modern SaaS applications
- Material Design principles
- Tailwind CSS utilities

**Key Characteristics**:
- Clean and minimal
- Card-based layouts
- Subtle shadows and depth
- Consistent spacing
- Modern typography
- Smooth interactions