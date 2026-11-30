

GFM SIP — Implementation Plan
## Project Overview
GFM SIP is a procurement management information system for PT Golden Fortune Makmur.
Development will be performed incrementally using Laravel. Each phase must be completed,
verified, and reviewed before proceeding to the next phase.
The implementation must follow:
- docs/PRD.md — Business requirements and functional scope
- docs/REFERENCES.md — Visual design references
- docs/UI_GUIDELINES.md — UI/UX and implementation standards
- AGENTS.md — AI agent development rules

## Development Principles
- Implement one phase at a time.
- Do not implement future phases without explicit approval.
- Review existing implementation before making changes.
- Use the PRD as the source of truth.
- Do not invent business rules or features.
- Avoid unnecessary dependencies and abstractions.
- Use real database data, not fake data.
- Test each phase before considering it complete.
- Preserve existing working functionality.
- Report unresolved issues and assumptions.

## Phase 1 — Project Foundation
## Objectives
Establish the Laravel application foundation and shared application interface.
## Scope
- Laravel project setup
- Database configuration
## • Authentication
- User management foundation
- Role-based access control for:
o Staf Administrasi

o Direktur
o Staf Penerima Lapangan
- Application layout
- Sidebar navigation
- Page header
- Shared UI components
- Dashboard foundation
- Logout functionality
- Authorization foundation
## UI
- Create the main application layout.
- Implement sidebar navigation according to role.
- Establish consistent page structure.
- Implement shared components such as buttons, cards, badges, tables, and form fields
where necessary.
- Follow UI_GUIDELINES.md.
## Verification
- Application can run locally.
- Users can authenticate and log out.
- Role restrictions work.
- Unauthorized users cannot access restricted pages.
- Layout works on desktop and smaller screens.
- No nonfunctional UI elements are presented as completed features.
## Completion Criteria
The application foundation is stable and ready for master data implementation.

## Phase 2 — Master Data
## Objectives
Implement the master data required by procurement transactions.
## Scope
- Client management
- Vendor management
- Employee management
- CRUD operations according to PRD
- Search and filtering where appropriate
- Form validation

- Database relationships
## Verification
- Data can be created, viewed, edited, and deleted according to permissions.
- Validation works.
- Database persistence works.
- Relationships are correct.
- Authorization is enforced.
- Tables and forms follow UI guidelines.
## Completion Criteria
All required master data is functional and can be used by subsequent modules.

## Phase 3 — Procurement Transactions
## Objectives
Implement procurement transaction management.
## Scope
- Create procurement transaction
- Transaction list
- Transaction detail
- Client information
- Transaction information
- Goods procurement requirements
- Service procurement requirements where applicable
- Transaction data validation
- Transaction relationships
## Verification
- Transactions can be created and retrieved.
- Required information is validated.
- Requirements can be managed according to PRD.
- Transaction details display correct data.
- Role restrictions work.
## Completion Criteria
Transactions and their requirements can be managed and are ready for vendor offer
processing.


Phase 4 — Vendor Offers and Selection
## Objectives
Implement vendor offer management and vendor selection for goods procurement.
## Scope
- Input vendor offers for procurement requirements
- Multiple offers per requirement
- Offer comparison
- Vendor selection
- Exactly one selected offer per requirement
- Selected offer becomes the purchase price source
## Verification
- Multiple offers can be recorded for one requirement.
- Offers are correctly associated with vendors.
- Selection rules are enforced.
- Selected offer data is stored correctly.
- Unselected offers remain available for reference.
- Unauthorized users cannot perform restricted actions.
## Completion Criteria
Every procurement requirement can have vendor offers and a valid selected offer according
to PRD.

Phase 5 — Contracts and Financial
## Calculations
## Objectives
Implement contract preparation, financial calculations, and director approval.
## Scope
- Contract preparation
- Purchase cost calculation
- Markup configuration
- Selling price calculation

- Margin calculation
- Contract submission
- Director approval
- Rejection and revision
## • Resubmission
- Signed contract document upload
- Contract validity according to PRD
## Verification
- Financial calculations are performed on the backend.
- Calculations are correct.
- Contract submission conditions are enforced.
- Director approval and rejection work.
- Rejected contracts can be revised and resubmitted.
- Signed documents are uploaded and stored securely.
- Contract status follows PRD rules.
- Financial information is restricted according to roles.
## Completion Criteria
Contract workflows and financial calculations are functional and verified.

Phase 6 — Invoices and Payments
## Objectives
Implement client invoicing and payment recording.
## Scope
- Invoice creation
- Invoice information
- Invoice document handling where required
- Payment recording
- Payment history
- Payment receipts
- Outstanding payment calculation
- Invoice status:
o Belum Dibayar
o Dibayar Sebagian
o Lunas
## Verification
- Invoice data is correctly associated with transactions/contracts.

- Payments are recorded correctly.
- Partial and full payment calculations are correct.
- Invoice status is derived correctly.
- Payment history is preserved.
- Validation and permissions work.
## Completion Criteria
Invoice and payment management is functional and accurate.

## Phase 7 — Purchase Orders
## Objectives
Implement purchase order management for goods procurement.
## Scope
- Generate purchase orders
- One vendor per purchase order
- Multiple purchase orders per transaction when applicable
- Purchase order document
- Purchase order details
- Purchase order status:
o Diterbitkan
o Diterima
## Business Constraints
- Purchase orders are for goods procurement only.
- Purchase orders can be issued after the contract becomes Valid.
- Client payment is not a prerequisite for issuing a purchase order.
- Follow the PRD for all other rules.
## Verification
- Purchase order conditions are enforced.
- Vendor association is correct.
- Purchase order data is accurate.
- Purchase order documents can be generated or handled as required.
- Status transitions follow PRD.
## Completion Criteria
Purchase orders can be issued and managed correctly.


Phase 8 — Goods Receiving and
## Discrepancy Management
## Objectives
Implement goods receiving and field inspection.
## Scope
- Goods receiving records
- Inspection records
- Receiving status:
o Sesuai
o Terdapat Ketidaksesuaian
- Discrepancy types:
o Rusak
o Kurang Jumlah
o Tidak Sesuai Spesifikasi
o Lainnya
- Follow-up actions:
o Retur
o Penggantian
o Pengiriman Kekurangan
o Lainnya
- Follow-up status:
o Dalam Proses
o Selesai
- Supporting documentation where required
## Role Restrictions
Staf Penerima Lapangan must not access:
- Purchase prices
- Selling prices
## • Markup
## • Margins
## Verification
- Receiving records can be created.
- Inspection records are accurate.
- Discrepancies can be recorded.
- Follow-up records can be updated.
- Role restrictions are enforced on the backend and UI.

- Receiving and discrepancy data are associated correctly with purchase orders.
## Completion Criteria
Goods receiving, inspection, and discrepancy follow-up are functional.

Phase 9 — Service Procurement and
## Workforce Management
## Objectives
Implement service procurement and workforce management.
## Scope
- Service procurement requirements
- Workforce positions
- Workforce quantities
- Workforce needs
- Service costs
- Markup and selling price
- Margin calculation
- Service contracts
- Director approval
- Signed contract documents
- Invoices and payments
- PKS per worker
- Workforce placement
- Placement status:
o Direncanakan
o Berlangsung
o Selesai
- PKS status:
o Draft
o Menunggu Tanda Tangan
o Ditandatangani
## Verification
- Service requirements can be managed.
- Workforce needs are recorded accurately.
- Financial calculations are correct.
- Contract approval follows PRD.
- PKS documents are managed correctly.
- Workforce placements are associated correctly.

- Statuses follow documented rules.
## Completion Criteria
Service procurement, PKS, and workforce placement workflows are functional.

Phase 10 — Integration, Testing, and
## Refinement
## Objectives
Verify the integrated system and improve overall quality.
## Scope
- Integration testing
- Role-based access testing
- Business workflow testing
- Form validation testing
- Financial calculation testing
- Database integrity testing
- UI consistency review
- Responsive layout review
- Error handling
- Empty states
- Performance review
- Security review
- Bug fixing
## Verification
- Complete goods procurement workflow works.
- Complete service procurement workflow works.
- Roles and permissions are correct.
- Financial calculations are correct.
- Database relationships are consistent.
- Documents are handled securely.
- No critical bugs remain.
- All implemented functionality is verified.
## Completion Criteria
GFM SIP is stable, integrated, and ready for demonstration or deployment preparation.


## Agent Execution Rules
When asked to implement a phase:
- Read the PRD and relevant documentation.
- Inspect the current codebase.
- Confirm the phase scope.
- Identify required database, backend, UI, and test changes.
- Implement only the requested phase.
- Test all relevant functionality.
- Report completed work and test results.
Do not automatically continue to the next phase after completing the current phase.
A phase is considered complete only after implementation, verification, and review.
