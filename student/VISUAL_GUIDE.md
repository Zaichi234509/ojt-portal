# Visual Guide - Student Portal

## 📱 Screen-by-Screen Walkthrough

This guide describes what you'll see on each screen of the student portal.

---

## 🔐 Login Page

**URL**: `http://localhost/Codes/student/`

### Layout
```
┌─────────────────────────────────┐
│                                 │
│    [OJT Student Portal Logo]    │
│    Student Portal               │
│    OJT Management System        │
│                                 │
│    ┌─────────────────────┐     │
│    │ Student ID          │     │
│    │ [Input Field]       │     │
│    └─────────────────────┘     │
│                                 │
│    ┌─────────────────────┐     │
│    │ Password            │     │
│    │ [Input Field]       │     │
│    └─────────────────────┘     │
│                                 │
│    ┌─────────────────────┐     │
│    │      LOGIN          │     │
│    └─────────────────────┘     │
│                                 │
│  Forgot password?               │
│  Contact your coordinator       │
└─────────────────────────────────┘
```

### Features
- Clean, centered login form
- Gradient background (indigo)
- White card with shadow
- Error/success messages appear above form
- Mobile-optimized input fields

---

## 🏠 Dashboard (Home)

**URL**: `dashboard.php`

### Layout
```
┌─────────────────────────────────┐
│ [Header: OJT Student Portal] [👤]│
├─────────────────────────────────┤
│ Welcome, Juan Dela Cruz!        │
│ 23-23001 | Section 4B           │
│                                 │
│ ┌─────────────────────────────┐ │
│ │ OJT Progress                │ │
│ │                             │ │
│ │  200hrs    200hrs   400hrs  │ │
│ │ Complete  Remaining  Total  │ │
│ │                             │ │
│ │ [████████████░░░░] 50.0%    │ │
│ │                             │ │
│ │ Company: ABC Corporation    │ │
│ └─────────────────────────────┘ │
│                                 │
│ ┌──────┐ ┌──────┐ ┌──────┐ ┌──┐│
│ │  ✓   │ │  ⏳  │ │  !   │ │🔔││
│ │  5   │ │  2   │ │  0   │ │ 3││
│ │Approv│ │Pendin│ │Missin│ │New││
│ └──────┘ └──────┘ └──────┘ └──┘│
│                                 │
│ ┌─────────────────────────────┐ │
│ │ Recent Activity             │ │
│ │ ┌─────────────────────────┐ │ │
│ │ │ 📝 Submitted Registration│ │ │
│ │ │    Pending review        │ │ │
│ │ │    May 15, 2025 9:30 AM  │ │ │
│ │ └─────────────────────────┘ │ │
│ └─────────────────────────────┘ │
│                                 │
│ [📄 Submit Documents] [📢 Alerts]│
├─────────────────────────────────┤
│ [🏠] [📄] [📊] [📢] [👤]        │
└─────────────────────────────────┘
```

### Elements
1. **Welcome Section**: Personalized greeting with student info
2. **Progress Card**: Visual hour tracking with progress bar
3. **Stats Grid**: 4 colorful stat cards (2x2 on mobile)
4. **Activity Feed**: Recent 5 activities with icons
5. **Quick Actions**: Large buttons for common tasks
6. **Bottom Nav**: 5 navigation items

---

## 📄 Documents Page

**URL**: `documents.php`

### Layout
```
┌─────────────────────────────────┐
│ [Header: OJT Student Portal] [👤]│
├─────────────────────────────────┤
│ My Documents                    │
│ Submit and track your OJT reqs  │
│                                 │
│ ┌─────────────────────────────┐ │
│ │ Registration Form   [Pending]│ │
│ │                              │ │
│ │ Submitted: May 15, 2025     │ │
│ │ [View File]                  │ │
│ └─────────────────────────────┘ │
│                                 │
│ ┌─────────────────────────────┐ │
│ │ Monitoring Sheet   [Missing] │ │
│ │                              │ │
│ │ [Choose file]    [Submit]   │ │
│ └─────────────────────────────┘ │
│                                 │
│ ┌─────────────────────────────┐ │
│ │ Recommendation  [Approved ✓] │ │
│ │                              │ │
│ │ Submitted: May 10, 2025     │ │
│ │ Remarks: Well done!          │ │
│ │ [View File]                  │ │
│ └─────────────────────────────┘ │
│                                 │
│ [Continues for all 7 docs...]   │
├─────────────────────────────────┤
│ [🏠] [📄] [📊] [📢] [👤]        │
└─────────────────────────────────┘
```

### Features
- **Document Cards**: Each requirement has a card
- **Status Badges**: Color-coded (green, yellow, red, gray)
- **Upload Interface**: File selector + submit button
- **Remarks Display**: Coordinator feedback visible
- **Re-submission**: Available for rejected docs

---

## 📊 Activity Monitoring

**URL**: `monitoring.php`

### Layout
```
┌─────────────────────────────────┐
│ [Header: OJT Student Portal] [👤]│
├─────────────────────────────────┤
│ Activity Log                    │
│ Complete history of OJT         │
│                                 │
│ ┌────────┐ ┌────────┐          │
│ │   📊   │ │   ✓    │          │
│ │   15   │ │   10   │          │
│ │ Total  │ │Approved│          │
│ └────────┘ └────────┘          │
│                                 │
│ ┌─────────────────────────────┐ │
│ │ Activity Timeline           │ │
│ │                             │ │
│ │ ● Submitted Registration    │ │
│ │ │  [Pending]                │ │
│ │ │  📄 Registration          │ │
│ │ │  May 15, 2025 9:30 AM     │ │
│ │ │                           │ │
│ │ ● Hours Updated: +40        │ │
│ │ │  [Approved ✓]             │ │
│ │ │  Remarks: Good work!      │ │
│ │ │  May 14, 2025 2:15 PM     │ │
│ │ │                           │ │
│ │ ● Document Approved         │ │
│ │    [Approved ✓]             │ │
│ │    📄 Training Plan         │ │
│ │    May 10, 2025 10:00 AM    │ │
│ │                             │ │
│ └─────────────────────────────┘ │
├─────────────────────────────────┤
│ [🏠] [📄] [📊] [📢] [👤]        │
└─────────────────────────────────┘
```

### Features
- **Timeline View**: Vertical timeline with connecting line
- **Activity Markers**: Circle bullets for each activity
- **Status Badges**: Color-coded status indicators
- **Detailed Info**: Document type, remarks, dates
- **Summary Stats**: Total and approved counts

---

## 📢 Announcements

**URL**: `announcements.php`

### Layout
```
┌─────────────────────────────────┐
│ [Header: OJT Student Portal] [👤]│
├─────────────────────────────────┤
│ Announcements                   │
│ Messages from your coordinator  │
│                                 │
│ ┌─────────────────────────────┐ │
│ │ OJT Deadline Reminder [New] │ │
│ │                             │ │
│ │ From: cbacoordinator        │ │
│ │ May 16, 2025 8:00 AM        │ │
│ │                             │ │
│ │ Please submit all remaining │ │
│ │ documents by May 31, 2025.  │ │
│ │                             │ │
│ │ [Mark as Read]              │ │
│ └─────────────────────────────┘ │
│                                 │
│ ┌─────────────────────────────┐ │
│ │ Company Visit Schedule      │ │
│ │                             │ │
│ │ From: cbacoordinator        │ │
│ │ May 10, 2025 3:30 PM        │ │
│ │                             │ │
│ │ Site visits scheduled for   │ │
│ │ next week. Check schedule.  │ │
│ └─────────────────────────────┘ │
├─────────────────────────────────┤
│ [🏠] [📄] [📊] [📢] [👤]        │
└─────────────────────────────────┘
```

### Features
- **Unread Highlighting**: Blue left border + "New" badge
- **Sender Info**: Coordinator username displayed
- **Timestamps**: When announcement was sent
- **Message Content**: Full text with line breaks
- **Mark as Read**: Button to dismiss notification

---

## 👤 Profile Page

**URL**: `profile.php`

### Layout
```
┌─────────────────────────────────┐
│ [Header: OJT Student Portal] [👤]│
├─────────────────────────────────┤
│     ┌──────┐                    │
│     │  J   │  Juan Dela Cruz    │
│     └──────┘  23-23001          │
│                                 │
│ ┌─────────────────────────────┐ │
│ │ Personal Information        │ │
│ │                             │ │
│ │ Gender:           Male      │ │
│ │ Department:       CBA       │ │
│ │ Program:          BSBA      │ │
│ │ Section:          4B        │ │
│ └─────────────────────────────┘ │
│                                 │
│ ┌─────────────────────────────┐ │
│ │ OJT Information             │ │
│ │                             │ │
│ │ Company:      ABC Corp      │ │
│ │ Hours:        200 / 400     │ │
│ │ Submitted:    7 docs        │ │
│ │ Approved:     5 docs        │ │
│ │ Enrolled:     Jun 7, 2025   │ │
│ └─────────────────────────────┘ │
│                                 │
│ ┌─────────────────────────────┐ │
│ │ Account Settings            │ │
│ │                             │ │
│ │ [Change Password]           │ │
│ │ [Logout]                    │ │
│ └─────────────────────────────┘ │
├─────────────────────────────────┤
│ [🏠] [📄] [📊] [📢] [👤]        │
└─────────────────────────────────┘
```

### Features
- **Avatar**: First letter of name in circle
- **Info Grid**: Key-value pairs
- **Academic Details**: Department, program, section
- **OJT Stats**: Company, hours, documents
- **Account Actions**: Change password, logout

---

## 🔑 Change Password

**URL**: `change_password.php`

### Layout
```
┌─────────────────────────────────┐
│ [Header: OJT Student Portal] [👤]│
├─────────────────────────────────┤
│ Change Password                 │
│ Update your account password    │
│                                 │
│ ┌─────────────────────────────┐ │
│ │ Current Password            │ │
│ │ [••••••••]                  │ │
│ │                             │ │
│ │ New Password                │ │
│ │ [••••••••]                  │ │
│ │                             │ │
│ │ Confirm New Password        │ │
│ │ [••••••••]                  │ │
│ │                             │ │
│ │ [Update] [Cancel]           │ │
│ └─────────────────────────────┘ │
│                                 │
│ ┌─────────────────────────────┐ │
│ │ Password Requirements       │ │
│ │                             │ │
│ │ ✓ Minimum 6 characters      │ │
│ │ ✓ Must match confirmation   │ │
│ └─────────────────────────────┘ │
├─────────────────────────────────┤
│ [🏠] [📄] [📊] [📢] [👤]        │
└─────────────────────────────────┘
```

---

## 🎨 Color Guide

### Status Colors
- **Approved**: Green (#10B981) - Success
- **Pending**: Yellow (#F59E0B) - Warning
- **Missing**: Red (#EF4444) - Danger
- **Rejected**: Red (#EF4444) - Error

### Component Colors
- **Primary**: Indigo (#4F46E5) - Buttons, links, active states
- **Background**: Light gray (#F3F4F6) - Page background
- **Surface**: White (#FFFFFF) - Cards, modals
- **Text**: Dark gray (#111827) - Primary text
- **Text Secondary**: Medium gray (#6B7280) - Labels, subtitles

### Interactive States
- **Hover**: Darker shade of base color
- **Active**: Primary color
- **Focus**: Primary color border
- **Disabled**: Light gray (#D1D5DB)

---

## 📱 Mobile Navigation

### Bottom Nav Icons
```
┌───┬───┬───┬───┬───┐
│ 🏠│📄│📊│📢│👤│
│   │   │   │   │   │
│Hom│Doc│Act│Ale│Pro│
└───┴───┴───┴───┴───┘
```

- **Home** (🏠): Dashboard
- **Documents** (📄): Document management
- **Activity** (📊): Monitoring timeline
- **Alerts** (📢): Announcements
- **Profile** (👤): Student profile

### Active State
- Icon and text turn primary color (indigo)
- No background change (clean look)
- Smooth transition (0.3s)

---

## 🖼️ Empty States

### No Documents
```
┌─────────────────┐
│                 │
│      📄         │
│                 │
│  No documents   │
│   submitted     │
│                 │
└─────────────────┘
```

### No Activities
```
┌─────────────────┐
│                 │
│      📊         │
│                 │
│  No activities  │
│   recorded yet  │
│                 │
└─────────────────┘
```

### No Announcements
```
┌─────────────────┐
│                 │
│      📢         │
│                 │
│ No announcements│
│      yet        │
│                 │
└─────────────────┘
```

---

## ✨ Animations & Transitions

1. **Page Loads**: Fade in (0.3s)
2. **Buttons**: Scale on press (0.2s)
3. **Progress Bar**: Width transition (0.5s)
4. **Nav Items**: Color change (0.3s)
5. **Cards**: Hover lift (0.2s)

---

## 📐 Spacing System

- **Extra Small**: 4px
- **Small**: 8px
- **Medium**: 16px
- **Large**: 24px
- **Extra Large**: 32px

Used consistently throughout the interface for:
- Padding
- Margins
- Gaps between elements

---

## 🎯 Touch Targets

All interactive elements meet minimum size:
- **Buttons**: 44px × 44px minimum
- **Nav Items**: 60px × 60px
- **Form Inputs**: 48px height
- **Card Tap Areas**: Full card width

---

This visual guide gives you a complete picture of what students will see and interact with in the portal!
