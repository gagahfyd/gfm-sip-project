

GFM SIP — UI Guidelines
## 1. Design Direction
GFM SIP is an internal enterprise procurement management system for PT Golden Fortune
## Makmur.
The interface must feel:
- Professional and trustworthy
- Clean and structured
- Practical for daily administrative work
- Information-dense but easy to scan
- Consistent across all modules
- Modern without unnecessary decoration
Prioritize usability, clarity, consistency, and functional completeness over visual novelty.
## 2. Design References
Use docs/REFERENCES.md and its accompanying screenshots as visual references.
References are inspiration for:
- Layout composition
- Sidebar navigation
- Dashboard structure
## • Cards
- Table styling
## • Spacing
- Visual hierarchy
Do not copy reference content, branding, business logic, or features that are not part of GFM
SIP's PRD.
## 3. Color System
Use a neutral enterprise interface.
Base colors
- Application background: light gray / neutral
- Main content surfaces: white
- Primary text: dark gray / near-black
- Secondary text: muted gray
- Borders: subtle light gray

Brand accent
- Primary accent: #FFCE2E
- Use yellow for important highlights, primary accent elements, and selected indicators
where appropriate.
- Do not overuse yellow for large surfaces or every button.
## Navigation
- Sidebar: neutral background
- Active navigation: dark navy background with clear contrast
- Inactive navigation: neutral text
- Hover states: subtle background changes
Maintain sufficient color contrast for readability.
## 4. Layout
Use a consistent application shell across authenticated pages.
## Sidebar
- Fixed or consistently positioned sidebar
- Company/system branding at the top
- Organized navigation by module
- Clear active navigation state
- Role-based navigation visibility
- User profile and logout area
## Main Content
- Consistent page padding
- Page title and description at the top
- Breadcrumbs when they provide useful navigation context
- Content organized into logical sections
- Avoid excessive empty space
- Avoid unnecessary decorative elements
Responsive behavior
- Desktop-first because the system is primarily used for administrative work
- Must remain usable on tablet and mobile
- Tables must have appropriate overflow handling
- Sidebar should adapt to smaller screens
## 5. Typography
Use a consistent sans-serif font throughout the application.

Typography hierarchy:
- Page title: prominent and clear
- Section heading: medium emphasis
- Card title: concise
- Body text: readable
- Supporting text: smaller and muted
Do not use excessive font sizes, font weights, or decorative typography.
Avoid unnecessary font changes between modules.
## 6. Cards
Cards should be used only when they help group information.
## Guidelines:
- White background
- Subtle border
- Consistent padding
- Consistent border radius
- Avoid excessive shadows
- Avoid decorative gradients
- Avoid unnecessary nested cards
Dashboard statistic cards must communicate useful business information and use real data.
## 7. Tables
Tables are a primary UI component in GFM SIP.
## Guidelines:
- Clear column headers
- Consistent row heights
- Subtle row dividers
- Appropriate column widths
- Readable data
- Action buttons grouped consistently
- Pagination when needed
- Search and filters only when relevant to the dataset
## Alignment
- Long descriptive text: left aligned
- Names and descriptions: left aligned
- Short values: centered
- Dates: centered

- Status badges: centered
- Numeric quantities: right aligned
- Currency: right aligned
- Actions: centered
Do not left-align every column by default.
Avoid excessively wide tables. Use wrapping, column sizing, or horizontal scrolling when
necessary.
## 8. Forms
Forms must be clear and easy to complete.
## Guidelines:
- Labels must always be visible
- Use appropriate input types
- Indicate required fields
- Validation errors must appear near the relevant fields
- Group related inputs
- Avoid overly long forms when sections can be organized logically
- Use consistent spacing
- Provide clear save, submit, cancel, and back actions
Do not rely on placeholder text as the only label.
- Buttons and Actions
Use consistent button hierarchy.
- Primary: main action on the page
- Secondary: alternative actions
- Destructive: delete or destructive operations
- Text/icon action: table-level actions where appropriate
Every visible action must have a real function.
Do not create buttons that do nothing.
Do not use href="#" as a placeholder for unfinished functionality.
## 10. Status Badges
Use badges to communicate business statuses.
## Guidelines:

- Use consistent colors for the same status across modules
- Status text must remain readable
- Do not rely on color alone
- Avoid overly saturated colors
- Use concise labels
Status colors must be consistent and meaningful.
## 11. Icons
Use icons consistently.
- Prefer a single icon library
- Use icons that clearly communicate their purpose
- Keep icon sizes consistent
- Avoid mixing different icon styles
- Do not use emoji as interface icons
Icons should support usability, not decoration.
- Feedback and States
Every relevant page must handle:
- Loading state
- Empty state
- Success feedback
- Validation errors
- Authorization errors
- Failure states
Empty states must explain why there is no data and provide a relevant action when
appropriate.
Do not use fake data to simulate completed functionality.
## 13. Dashboard
The dashboard must prioritize actionable business information.
## Use:
- Relevant statistics
- Pending approvals
- Recent transactions
- Important operational activities
## Avoid:

- Decorative charts without meaningful data
- Unnecessary statistics
- Fake activity feeds
- Repetitive cards
- Excessive gradients and visual decoration
Dashboard content must be relevant to the authenticated user's role.
- Role-Based Interface
GFM SIP has three primary roles:
## • Staf Administrasi
## • Direktur
## • Staf Penerima Lapangan
The interface must reflect the permissions defined in the PRD.
Do not merely hide unauthorized actions in the UI. Authorization must also be enforced on
the backend.
Staf Penerima Lapangan must not have access to purchase prices, selling prices, markup, or
margins.
- Consistency and Reusability
Reuse shared layouts and components where appropriate.
## Examples:
## • Sidebar
- Page header
## • Buttons
- Form fields
## • Table
- Status badges
## • Modal
## • Alert
## • Pagination
Do not create unnecessary abstractions or generic component systems.
A component should be created when it has a clear purpose or is reused meaningfully.
## 16. Implementation Rules
- Follow the existing design system
- Prefer maintainable Blade templates

- Use Tailwind CSS consistently if adopted by the project
- Use Alpine.js only for lightweight interactions if needed
- Keep business logic out of UI templates
- Do not introduce unnecessary dependencies
- Do not redesign existing pages without explicit instruction
## 17. Quality Standard
Before considering a page complete, verify:
- Layout consistency
- Spacing consistency
- Typography hierarchy
- Table alignment
- Responsive behavior
- Accessibility basics
- Functional buttons and forms
- Correct role-based access
- Real data integration
- Loading, empty, and error states
The result must look like a cohesive enterprise application, not a collection of unrelated AI-
generated screens.
