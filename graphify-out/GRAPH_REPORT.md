# Graph Report - ecom  (2026-10-22)

## Corpus Check
- 307 files · ~117,780 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 23 file(s) not represented in the graph (top: (none) 17, .css 3, .example 1)

## Summary
- 1893 nodes · 3630 edges · 248 communities (53 shown, 195 thin omitted)
- Extraction: 97% EXTRACTED · 3% INFERRED · 0% AMBIGUOUS · INFERRED: 109 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Community Hubs (Navigation)
- Product Admin Controller
- Tracking Integrations Admin
- Admin JavaScript Behaviors
- Category Admin Controller
- Auth Requests and Throttling
- Shipment Booking Drivers
- Shared Admin CRUD Controllers
- Order Admin Controller
- Frontend Dependencies
- Slider Admin and Image Storage
- Auth and Area Controllers
- Dashboard Tests
- Coupon Module Code
- Eloquent Models
- Shop Settings Model
- Admin Form Requests
- Order Creation Tests
- Admin RBAC
- Dashboard Metrics Controller
- Auth and Profile Controllers
- Courier HTTP Clients
- Courier Admin Controller
- Order Items and Status History
- Pathao API Client
- Order Index Tests
- Model Factories
- Migrations: Users and Cache
- Customer Controller and Model
- Permission Middleware and Bootstrap
- Order Row Action Tests
- Role and Permission Models
- Settings and Refresh Tests
- Courier Configuration Request
- Courier Booking Concepts
- Editor HTML Sanitizer
- Coupon Factory
- Product Module Plan
- Courier Settings Tests
- Pathao Client Tests
- Auth and Permission Controllers
- Order Model and Totals
- Coupon, Permission, Profile Requests
- Delivery Area Requests
- Order Validation Request
- Admin Design System
- Admin Shell and Auth Model
- Laravel Boost Guidelines
- Delivery Area Admin
- Slug and SKU Traits
- Product Factory
- Tracking Integration Factory
- Policy Pages Module
- Coupon Controller Tests
- Order Printing Tests
- Product SKU Tests
- Admin User Management
- Pathao Location Controller
- Dashboard Module
- Courier Model Tests
- Delivery Area Tests
- Slider Controller Tests
- Coupon Request Rules
- Order Factory
- Slider Module
- Steadfast Client Tests
- General Settings Controller
- App Service Provider
- Composer Manifest
- Composer Dev Dependencies
- Composer Scripts
- Migrations: Admin and Permissions
- Migrations: Admin Role and Shipments
- Database Seeders
- Delivery and General Settings
- Coupon Module Docs
- Customer Controller Tests
- General Settings Tests
- Order Bulk Tests
- Order Index Test Helpers
- Policy Pages Controller
- Delivery Area Factory
- Order Shipment Factory
- Product Variant Factory
- Slider Factory
- Image Storage Trait
- Update Coupon Request
- Composer Config
- Product Form Components
- Order Form Layout
- Tracking Integrations Module
- Courier Exceptions
- PHP Runtime Dependencies
- Courier Factory
- Status History Factory
- Migrations: Jobs
- Courier Form Script
- Printing Module
- Order Form Partials
- Role Controller
- Storeadminrequest
- Updatecourierrequest
- Storepermissionrequest
- Updategeneralsettingsrequest
- Autoload
- Orderfactory
- 2026 10 14
- 2026 10 15
- 2026 10 15
- 2026 10 22
- Updaterolerequest
- Static
- 2026 10 14
- 2026 10 14
- 2026 10 14
- 2026 10 14
- 2026 10 14
- 2026 10 14
- 2026 10 15
- 2026 10 15
- 2026 10 15
- 2026 10 15
- 2026 10 15
- 2026 10 15
- 2026 10 15
- 2026 10 15
- 2026 10 21
- 2026 10 22
- 2026 10 22
- Phpunit Framework Testcase
- Product Module Task Plan
- Charts
- Products Images
- Autoload Dev
- Extra
- Pathao Brand Asset
- Steadfast Brand Asset
- Orders Courier
- Orders Line Row
- Orders Product Cards
- Products Variant Row
- Storefront Scope Decision
- Categories Create
- Categories Edit
- Coupons Create
- Coupons Edit
- Orders Create
- Orders Edit
- Permissions Create
- Permissions Edit
- Products Create
- Products Edit
- Roles Create
- Roles Edit
- Couriers Create
- Couriers Edit
- Delivery Areas Create
- Delivery Areas Edit
- Tracking Create
- Tracking Edit
- Sliders Create
- Sliders Edit
- Robots Crawl Policy
- Delivery Area Toggle
- Storefront Plan

## God Nodes (most connected - your core abstractions)
1. `Order` - 92 edges
2. `Admin` - 77 edges
3. `Courier` - 71 edges
4. `Product` - 51 edges
5. `Category` - 45 edges
6. `TestCase` - 44 edges
7. `Controller` - 43 edges
8. `OrderController` - 36 edges
9. `OrderShipment` - 34 edges
10. `Role` - 33 edges

## Surprising Connections (you probably didn't know these)
- `x-admin.range-picker Component` --implements--> `x-admin Component Library`  [INFERRED]
  tasks/dashboard-plan.md → DESIGN.md
- `Coupon Scope Picker Dialog` --semantically_similar_to--> `Order Form Product Picker`  [INFERRED] [semantically similar]
  tasks/coupon-plan.md → DESIGN.md
- `{closure#3}()` --references--> `Order`  [EXTRACTED]
  database/factories/OrderFactory.php → app/Models/Order.php
- `{closure#1}()` --references_constant--> `Order`  [EXTRACTED]
  tests/Feature/OrderIndexTest.php → app/Models/Order.php
- `{closure#8}()` --references--> `OrderItem`  [EXTRACTED]
  tests/Feature/OrderIndexTest.php → app/Models/OrderItem.php

## Import Cycles
- None detected.

## Hyperedges (group relationships)
- **Product data model plus shared image optimisation contract** — product_category_tree [INFERRED 0.85]
- **Per-Row Status Toggle Pattern (PATCH that redirects back)** — tasks_slider_plan_status_toggle, tasks_coupon_todo_status_toggle, tasks_delivery_todo_status_toggle, tasks_tracking_todo_status_switch [INFERRED 0.85]
- **Console Component Reuse (table, field, save bar, delete action)** — design_component_library, design_table_component, design_field_component, design_save_bar, design_delete_action_component [EXTRACTED 1.00]
- **Encrypted Write-Only Secret Handling** — product_couriers_module, tasks_couriers_plan_credentials_encrypted, tasks_tracking_plan_token_write_only, tasks_tracking_todo_dont_flash_token [INFERRED 0.85]

## Communities (248 total, 195 thin omitted)

### Community 0 - "Product Admin Controller"
Cohesion: 0.05
Nodes (14): {closure#1}(), {closure#2}(), {closure#3}(), ProductController, {closure#1}(), StoreProductRequest, UpdateProductRequest, HasGeneratedSku (+6 more)

### Community 1 - "Tracking Integrations Admin"
Cohesion: 0.05
Nodes (6): TrackingIntegrationController, StoreTrackingIntegrationRequest, UpdateTrackingIntegrationRequest, TrackingIntegration, {closure#1}(), TrackingIntegrationTest

### Community 2 - "Admin JavaScript Behaviors"
Cohesion: 0.03
Nodes (51): areaSelect, bulkForm, citySelect, clocks, colorPreview, commentDialog, couponCodeField, couponScope (+43 more)

### Community 3 - "Category Admin Controller"
Cohesion: 0.07
Nodes (13): CategoryController, {closure#1}(), {closure#4}(), {closure#5}(), {closure#6}(), {closure#4}(), {closure#1}(), StoreCategoryRequest (+5 more)

### Community 4 - "Auth Requests and Throttling"
Cohesion: 0.06
Nodes (5): ForgotPasswordRequest, LoginRequest, AdminResetPassword, AdminPasswordResetTest, {closure#1}()

### Community 5 - "Shipment Booking Drivers"
Cohesion: 0.10
Nodes (4): ShipmentBooker, SteadfastClient, OrderShipment, OrderCourierTest

### Community 6 - "Shared Admin CRUD Controllers"
Cohesion: 0.09
Nodes (23): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}(), {closure#3}(), {closure#5}(), {closure#6}() (+15 more)

### Community 7 - "Order Admin Controller"
Cohesion: 0.12
Nodes (3): {closure#8}(), {closure#9}(), OrderController

### Community 8 - "Frontend Dependencies"
Cohesion: 0.07
Nodes (30): dependencies, chart.js, jquery, select2, trix, devDependencies, concurrently, laravel-vite-plugin (+22 more)

### Community 9 - "Slider Admin and Image Storage"
Cohesion: 0.11
Nodes (5): {closure#1}(), SliderController, StoreSliderRequest, UpdateSliderRequest, Slider

### Community 15 - "Admin Form Requests"
Cohesion: 0.12
Nodes (4): UpdateAdminRolesRequest, ResetPasswordRequest, StoreCourierRequest, StoreRoleRequest

### Community 17 - "Admin RBAC"
Cohesion: 0.16
Nodes (5): {closure#1}(), Admin, {closure#1}(), {closure#1}(), RolePermissionSeeder

### Community 19 - "Auth and Profile Controllers"
Cohesion: 0.13
Nodes (5): ForgotPasswordController, CustomerController, CustomerLookupController, ProfileController, Controller

### Community 20 - "Courier HTTP Clients"
Cohesion: 0.18
Nodes (5): {closure#1}(), {closure#2}(), {closure#1}(), {closure#2}(), {closure#1}()

### Community 22 - "Order Items and Status History"
Cohesion: 0.13
Nodes (4): {closure#12}(), {closure#16}(), OrderItem, OrderStatusHistory

### Community 23 - "Pathao API Client"
Cohesion: 0.22
Nodes (4): PathaoClient, PathaoException, {closure#1}(), PathaoTokenManager

### Community 25 - "Model Factories"
Cohesion: 0.15
Nodes (5): AdminFactory, CustomerFactory, PermissionFactory, ProductImageFactory, RoleFactory

### Community 26 - "Migrations: Users and Cache"
Cohesion: 0.16
Nodes (8): {closure#1}(), {closure#2}(), {closure#3}(), {closure#1}(), {closure#2}(), {closure#1}(), {closure#2}(), {closure#3}()

### Community 27 - "Customer Controller and Model"
Cohesion: 0.18
Nodes (4): {closure#1}(), {closure#2}(), {closure#3}(), Customer

### Community 28 - "Permission Middleware and Bootstrap"
Cohesion: 0.15
Nodes (4): EnsureAdminHasPermission, {closure#1}(), {closure#4}(), {closure#5}()

### Community 29 - "Order Row Action Tests"
Cohesion: 0.14
Nodes (3): ExampleTest, OrderRowActionTest, TestCase

### Community 30 - "Role and Permission Models"
Cohesion: 0.17
Nodes (5): {closure#1}(), {closure#2}(), {closure#3}(), Permission, User

### Community 33 - "Courier Booking Concepts"
Cohesion: 0.16
Nodes (13): Order Form Courier Block, Couriers and Shipment Booking, Shipment States (pending, created, manual, failed, unknown), Mocked fetch Endpoint Stub, Cascade Probe Page, Pathao City-Zone-Area Cascade Markup, Couriers Settings Module, City/Zone/Area 24-Hour Location Cache (+5 more)

### Community 36 - "Product Module Plan"
Cohesion: 0.15
Nodes (12): HasGeneratedSku Trait, Self-Referencing Three-Level Category Tree, Derived Customer-Facing Price, Product Variants with JSON option_values, Products, Images and Variants Catalog, Open questions: currency, storefront facets, image cap, Implementation Plan: Product module (back office), Risks and mitigations for the product module (+4 more)

### Community 40 - "Order Model and Totals"
Cohesion: 0.19
Nodes (3): {closure#7}(), {closure#1}(), Order

### Community 41 - "Coupon, Permission, Profile Requests"
Cohesion: 0.15
Nodes (3): {closure#1}(), UpdatePermissionRequest, UpdateProfileRequest

### Community 44 - "Admin Design System"
Cohesion: 0.15
Nodes (6): Colour Tokens in admin.css @theme, Counter Design World, Geometry Tokens (radius, shadow, spacing), label-micro Utility, Console Mail Theme, Console Type Scale

### Community 45 - "Admin Shell and Auth Model"
Cohesion: 0.15
Nodes (12): Admin Auth Shell (admin-auth layout), Signed-In Admin Shell, admin.permission:<slug> Middleware, Sidebar Rail Navigation, Toast Notice, Dedicated admins Table and admin Guard, Admin Password Reset (single-use five-minute link), Role-Based Access Control (roles, permissions, pivots) (+4 more)

### Community 46 - "Laravel Boost Guidelines"
Cohesion: 0.21
Nodes (10): .ai/rules Path-Scoped Rule Index, Artisan Command Workflow, Eloquent API Resources and Versioning, Laravel Boost Guidelines, PHPUnit Test Runner, Laravel Pint Formatter, Vite Frontend Bundling Rule, composer require laravel/boost --dev + php artisan boost:install (+2 more)

### Community 48 - "Slug and SKU Traits"
Cohesion: 0.18
Nodes (3): {closure#1}(), {closure#1}(), HasUniqueSlug

### Community 56 - "Pathao Location Controller"
Cohesion: 0.36
Nodes (4): {closure#1}(), {closure#2}(), {closure#3}(), PathaoLocationController

### Community 57 - "Dashboard Module"
Cohesion: 0.18
Nodes (9): Settings Pages Trix Editor, Trix Rich Text with Allowlist Sanitising, Four Seeded Policy Pages, Dashboard Overview Page, Previous-Window Delta Comparison, Five Order-State Buckets, x-admin.range-picker Component, Single JSON Chart Payload (+1 more)

### Community 63 - "Slider Module"
Cohesion: 0.22
Nodes (9): x-admin.delete-action Inline Confirm, One Gallery, One Drop Target, Image Facade Upload Pipeline, Logo (aspect-kept) and Favicon (square) Uploads, 1920x600 Banner Crop plus 480x150 Thumb, Position Ordering (position then id), Slider Module, sliders Table (+1 more)

### Community 67 - "Composer Manifest"
Cohesion: 0.22
Nodes (8): description, keywords, license, minimum-stability, name, prefer-stable, $schema, type

### Community 68 - "Composer Dev Dependencies"
Cohesion: 0.22
Nodes (9): require-dev, fakerphp/faker, laravel/boost, laravel/pail, laravel/pao, laravel/pint, mockery/mockery, nunomaduro/collision (+1 more)

### Community 69 - "Composer Scripts"
Cohesion: 0.22
Nodes (9): scripts, dev, post-autoload-dump, post-create-project-cmd, post-root-package-install, post-update-cmd, pre-package-uninstall, setup (+1 more)

### Community 73 - "Delivery and General Settings"
Cohesion: 0.25
Nodes (9): x-admin Component Library, x-admin.empty-state Component, x-admin.table Component, Delivery Charge Module, delivery_areas Table, Sort Order with Stable Serial Numbers, Four Tab Panels, One Form, General Settings Page (+1 more)

### Community 74 - "Coupon Module Docs"
Cohesion: 0.22
Nodes (9): Coupon Module, coupons Table, Discount Types (flat, percentage, free_delivery), Promotions Group Removal, coupon_product and coupon_category Pivots, Coupon Validity Window (starts_at, ends_at), Coupon Model Helpers, Coupon Index Status Switch (PATCH) (+1 more)

### Community 87 - "Composer Config"
Cohesion: 0.29
Nodes (7): pestphp/pest-plugin, php-http/discovery, config, allow-plugins, optimize-autoloader, preferred-install, sort-packages

### Community 88 - "Product Form Components"
Cohesion: 0.29
Nodes (6): x-admin.field Component, Repeatable Rows from Template, Tag Chip Editor, Task 12: Photo Handling on Product Form, Task 14: Description Editor and Keyword Tags, Task 16: File Dialog Must Not Disturb the Page

### Community 89 - "Order Form Layout"
Cohesion: 0.33
Nodes (5): Order Form Product Picker, Sticky Save Bar with Form State, Coupon Scope Picker Dialog, Task 15: Product Form Layout and UX, Task 18: Save Bar Reaches Pane Bottom

### Community 90 - "Tracking Integrations Module"
Cohesion: 0.29
Nodes (3): Tracking Integrations Module, Monochrome Platform Icon Tile, Tracking Integration Status Switch

### Community 92 - "PHP Runtime Dependencies"
Cohesion: 0.33
Nodes (6): require, intervention/image, laravel/framework, laravel/tinker, php, picqer/php-barcode-generator

### Community 95 - "Migrations: Jobs"
Cohesion: 0.33
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 96 - "Courier Form Script"
Cohesion: 0.40
Nodes (6): choose(), clear(), fill(), load(), setBusy(), syncCourier()

### Community 97 - "Printing Module"
Cohesion: 0.40
Nodes (4): picqer/php-barcode-generator Code128, Invoice Printing (two per A4), orders.printed Flag, Sticker Printing (75x100mm label)

### Community 98 - "Order Form Partials"
Cohesion: 0.40
Nodes (4): admin.orders._customer, admin.orders._details, admin.orders._lines, admin.orders._products

### Community 104 - "Autoload"
Cohesion: 0.40
Nodes (5): autoload, psr-4, App\\, Database\\Factories\\, Database\\Seeders\\

### Community 132 - "Product Module Task Plan"
Cohesion: 0.50
Nodes (4): Checkpoint: Product Admin, Phase 0: Database, Phase 1: Product Admin, Product Module Task Plan

### Community 136 - "Autoload Dev"
Cohesion: 0.67
Nodes (3): autoload-dev, psr-4, Tests\\

### Community 137 - "Extra"
Cohesion: 0.67
Nodes (3): extra, laravel, dont-discover

### Community 138 - "Pathao Brand Asset"
Cohesion: 0.67
Nodes (3): Pathao Red Circular Brand Mark, Courier Integration Branding Asset, Pathao Courier Logo

### Community 139 - "Steadfast Brand Asset"
Cohesion: 1.00
Nodes (3): Steadfast Brand Mark (green/black geometric segment plus lowercase wordmark), Courier Integration Logo Asset, Steadfast Courier Logo

## Knowledge Gaps
- **85 isolated node(s):** `concurrently`, `tailwindcss`, `@laravel/multiplex`, `chart.js`, `trix` (+80 more)
  These have ≤1 connection - possible missing edges or undocumented components. (Counts symbols only; 772 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **195 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `Admin` connect `Admin RBAC` to `Tracking Integrations Admin`, `Auth Requests and Throttling`, `Shipment Booking Drivers`, `Shared Admin CRUD Controllers`, `Auth and Area Controllers`, `Eloquent Models`, `Shop Settings Model`, `Courier HTTP Clients`, `Order Index Tests`, `Model Factories`, `Permission Middleware and Bootstrap`, `Order Row Action Tests`, `Role and Permission Models`, `Settings and Refresh Tests`, `Courier Settings Tests`, `Delivery Area Admin`, `Policy Pages Module`, `Coupon Controller Tests`, `Order Printing Tests`, `Admin User Management`, `Delivery Area Tests`, `Slider Controller Tests`, `App Service Provider`, `Customer Controller Tests`, `General Settings Tests`, `Order Bulk Tests`, `Order Index Test Helpers`?**
  _High betweenness centrality (0.112) - this node is a cross-community bridge._
- **What connects `concurrently`, `tailwindcss`, `@laravel/multiplex` to the rest of the system?**
  _85 weakly-connected nodes found - possible documentation gaps or missing edges._
- **Should `Product Admin Controller` be split into smaller, more focused modules?**
  _Cohesion score 0.052313883299798795 - nodes in this community are weakly interconnected._
- **Why does `Task 17: Blank SKU Is Generated` connect `Product Module Plan` to `Settings and Refresh Tests`?**
  _High betweenness centrality (0.073) - this node is a cross-community bridge._
- **Should `Tracking Integrations Admin` be split into smaller, more focused modules?**
  _Cohesion score 0.05017921146953405 - nodes in this community are weakly interconnected._
- **Should `Admin JavaScript Behaviors` be split into smaller, more focused modules?**
  _Cohesion score 0.03225806451612903 - nodes in this community are weakly interconnected._
- **Should `Category Admin Controller` be split into smaller, more focused modules?**
  _Cohesion score 0.06636500754147813 - nodes in this community are weakly interconnected._