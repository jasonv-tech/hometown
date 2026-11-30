# Dashboard UI Components

This directory contains the React-based dashboard UI for the application.

## Structure

```
resources/js/
├── components/
│   ├── ui/              # Reusable UI components
│   │   ├── Badge.jsx
│   │   ├── Button.jsx
│   │   ├── Card.jsx
│   │   ├── Input.jsx
│   │   ├── Select.jsx
│   │   ├── StatCard.jsx
│   │   └── index.js     # Export barrel file
│   └── dashboard/       # Dashboard-specific components
│       ├── Header.jsx
│       └── Sidebar.jsx
├── layouts/
│   └── DashboardLayout.jsx  # Main dashboard layout
├── pages/
│   ├── Dashboard.jsx    # Dashboard home page
│   ├── Profiles.jsx     # User profiles management
│   ├── Services.jsx     # Services management
│   └── Settings.jsx     # Settings page
├── app.jsx              # Main application entry point
└── bootstrap.js         # Laravel Echo & Axios setup

## Components

### UI Components

All UI components are located in `components/ui/` and can be imported from the barrel file:

```jsx
import { Button, Card, Badge, Input, Select, StatCard } from '../components/ui';
```

#### Button
Versatile button component with multiple variants and sizes.

**Props:**
- `variant`: 'primary' | 'secondary' | 'danger' | 'success' | 'outline'
- `size`: 'sm' | 'md' | 'lg'
- `className`: Additional CSS classes

**Example:**
```jsx
<Button variant="primary" size="md">Click me</Button>
```

#### Card
Container component with optional title and header actions.

**Props:**
- `title`: Card title
- `subtitle`: Card subtitle
- `headerAction`: React node for header actions
- `className`: Additional CSS classes

**Example:**
```jsx
<Card title="Recent Activity" headerAction={<Button>View All</Button>}>
  Card content here
</Card>
```

#### Badge
Small status indicator with different color variants.

**Props:**
- `variant`: 'default' | 'primary' | 'success' | 'warning' | 'danger' | 'info'
- `size`: 'sm' | 'md' | 'lg'

**Example:**
```jsx
<Badge variant="success">Active</Badge>
```

#### Input
Form input with label and error handling.

**Props:**
- `label`: Input label
- `error`: Error message
- `type`: Input type (default: 'text')

**Example:**
```jsx
<Input
  label="Email"
  type="email"
  error={errors.email}
/>
```

#### Select
Dropdown select component.

**Props:**
- `label`: Select label
- `error`: Error message
- `options`: Array of {value, label} objects

**Example:**
```jsx
<Select
  label="Role"
  options={[
    { value: 'admin', label: 'Admin' },
    { value: 'user', label: 'User' }
  ]}
/>
```

#### StatCard
Statistics display card with icon and trend indicators.

**Props:**
- `title`: Stat title
- `value`: Stat value
- `icon`: SVG path for icon
- `trend`: 'up' | 'down'
- `trendValue`: Trend percentage
- `trendLabel`: Trend description
- `color`: Icon background color

**Example:**
```jsx
<StatCard
  title="Total Users"
  value="2,543"
  trend="up"
  trendValue="+12.5%"
  color="blue"
/>
```

### Layout Components

#### DashboardLayout
Main layout wrapper with sidebar and header.

**Props:**
- `user`: Current user object
- `children`: Page content

**Example:**
```jsx
<DashboardLayout user={user}>
  <h1>Dashboard Content</h1>
</DashboardLayout>
```

#### Sidebar
Navigation sidebar with menu items.

**Props:**
- `isOpen`: Boolean for mobile sidebar state
- `onClose`: Function to close mobile sidebar

#### Header
Top header bar with search and user menu.

**Props:**
- `user`: Current user object
- `onMenuClick`: Function to open mobile menu

## Pages

### Dashboard
Main dashboard with statistics and recent activity.

### Profiles
User profile management with table view.

### Services
Service management with grid cards.

### Settings
User settings and preferences.

## Installation

1. Install dependencies:
```bash
npm install
```

2. Build for development:
```bash
npm run dev
```

3. Build for production:
```bash
npm run build
```

## Usage in Laravel

Include the dashboard in your Blade template:

```blade
@vite(['resources/css/app.css', 'resources/js/app.jsx'])
```

Ensure you have a div with id="app":
```html
<div id="app"></div>
```

## Customization

### Colors
All components use Tailwind CSS. Customize colors in your `tailwind.config.js`:

```js
module.exports = {
  theme: {
    extend: {
      colors: {
        primary: '#your-color',
      },
    },
  },
}
```

### Adding New Components

1. Create component in appropriate directory
2. Export from `components/ui/index.js` if it's a UI component
3. Import and use in pages

## Best Practices

- Use the reusable UI components instead of creating new ones
- Keep components small and focused
- Use Tailwind utility classes
- Follow the existing naming conventions
- Add PropTypes or TypeScript for type checking
