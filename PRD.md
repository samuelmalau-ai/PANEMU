# PRODUCT REQUIREMENTS DOCUMENT (PRD)

# PANEMU — Connecting Farmers to Better Markets

**Project Name:** PANEMU  
**Document:** Product Requirements Document  
**Version:** 2.0  
**Document Status:** Draft for Project Owner Review  
**Project Type:** Responsive Web Application  
**Platform:** Web  
**Backend:** Laravel  
**Frontend:** Blade, Tailwind CSS, JavaScript  
**Database:** MySQL  
**Primary Language:** Bahasa Indonesia  
**Development Environment:** Visual Studio Code, XAMPP, GitHub  
**AI Development Assistant:** GitHub Copilot  
**Last Updated:** 17 December 2026

---

# 1. PROJECT OVERVIEW

## 1.1 Project Description

PANEMU is an agricultural marketplace platform designed to connect farmers directly with buyers, collectors, resellers, and consumers through an internet-based marketplace.

PANEMU aims to provide a digital marketplace where agricultural products can be discovered, compared, purchased, and sold with better access to market information, transparent product information, and efficient transaction management.

The platform supports retail and wholesale transactions while allowing agricultural sellers to manage products, inventory, pricing, orders, and store information.

PANEMU is developed as a responsive web application using Laravel, MySQL, Blade, Tailwind CSS, and JavaScript.

PANEMU is not intended to be a generic e-commerce marketplace. Its product discovery, pricing, inventory, seller management, and transaction processes must accommodate the characteristics of agricultural products.

## 1.2 Product Name

**PANEMU**

The official project name is PANEMU.

The project must not use PANEMU.id as its official product name or branding unless explicitly approved by the Project Owner.

## 1.3 Tagline

**Connecting Farmers to Better Markets.**

## 1.4 Product Vision

To establish PANEMU as a digital agricultural marketplace that helps farmers reach wider markets, helps buyers discover agricultural products and suppliers, and facilitates more transparent and efficient agricultural transactions.

## 1.5 Product Mission

1. Connect farmers directly with potential buyers.
2. Expand market access for agricultural producers.
3. Facilitate retail and wholesale agricultural transactions.
4. Improve agricultural product and price transparency.
5. Provide practical digital tools for managing agricultural businesses.
6. Support agricultural market discovery through technology.
7. Develop a scalable marketplace infrastructure for future agricultural services.

---

# 2. PROBLEM STATEMENT

PANEMU is designed to address the following problems.

## 2.1 Limited Market Access

Farmers may have difficulty finding buyers beyond their existing networks.

PANEMU provides a digital platform where agricultural products can be discovered by buyers from different locations.

## 2.2 Inefficient Buyer and Seller Discovery

Buyers may have difficulty finding agricultural suppliers that match their product, location, quantity, and price requirements.

PANEMU provides search, filtering, product discovery, and supplier information.

## 2.3 Limited Price Transparency

Agricultural prices may vary depending on location, quantity, quality, market conditions, and transaction arrangements.

PANEMU aims to provide contextualized price information and facilitate product price comparison.

## 2.4 Agricultural Inventory Management Challenges

Agricultural products may be subject to changes in availability, quality, freshness, and quantity.

PANEMU provides product and stock management capabilities and listing expiration mechanisms.

## 2.5 Inefficient Transaction Management

Agricultural transactions involving bulk quantities may require communication, order management, shipping coordination, and price negotiation.

PANEMU aims to facilitate these processes through structured marketplace workflows.

## 2.6 Wholesale Transaction Challenges

Buyers purchasing agricultural products in larger quantities require information about minimum quantities, quantity-based prices, product availability, and seller conditions.

PANEMU provides wholesale purchasing features and quantity-based pricing mechanisms.

---

# 3. PRODUCT OBJECTIVES

PANEMU aims to achieve the following product objectives.

1. Provide a functional agricultural marketplace.
2. Allow sellers to publish and manage agricultural products.
3. Allow buyers to search, discover, and purchase products.
4. Support retail and wholesale purchasing.
5. Support quantity-based pricing.
6. Facilitate buyer and seller negotiation.
7. Provide transaction and order management.
8. Provide shipping and order tracking capabilities.
9. Support agricultural product listing expiration.
10. Provide marketplace administrative management.
11. Provide contextual agricultural market information.
12. Prepare the architecture for future AI-powered features.

## 3.1 Success Criteria

PANEMU development will be evaluated based on:

- Core marketplace functionality.
- Successful product listing and management.
- Functional search and product discovery.
- Functional cart and checkout.
- Reliable transaction state management.
- Correct price and quantity calculations.
- Secure user authentication and authorization.
- Reliable inventory management.
- Responsive UI/UX.
- Maintainable Laravel architecture.
- Tested business logic.
- No fake or simulated functionality presented as operational functionality.

---

# 4. TARGET USERS

## 4.1 Farmer

Farmers are users who sell agricultural products through PANEMU.

Farmers use the shared User Dashboard used by Buyers. Seller capabilities are available only after the farmer's application is approved by an administrator.

Approved farmers can:

- Create agricultural product listings.
- Manage stock.
- Manage product prices.
- Configure quantity-based pricing.
- Manage product expiration.
- Manage orders.
- Manage store information.
- Manage shipping settings.
- View sales information.
- Communicate with buyers.

## 4.2 Buyer

Buyers are users who purchase agricultural products through PANEMU. Buyers use the shared User Dashboard; they do not have a separate Buyer Dashboard.

Buyers can:

- Browse products.
- Search agricultural products.
- Filter products.
- Compare products.
- View seller profiles.
- Add products to cart.
- Purchase products.
- Track orders.
- Submit offers where supported.
- Communicate with sellers.
- Submit reviews where eligible.
- Manage addresses and account information.

## 4.3 Reseller

Resellers are users who purchase agricultural products for resale or redistribution.

Resellers use the shared User Dashboard. A reseller must submit an application and receive administrator approval before using seller capabilities.

Approved resellers may:

- Discover bulk products.
- Compare supplier prices.
- Purchase products in larger quantities.
- Access applicable wholesale pricing.
- Negotiate prices with sellers.
- Manage purchasing activities.
- Create agricultural product listings through a separate reseller store profile.

Reseller functionality may coexist with Buyer functionality. Role ownership and application approval are separate facts; seller access requires both the applicable seller role and an approved seller profile.

## 4.4 Administrator

Administrators are authorized personnel responsible for marketplace operations. They use the separate Admin Dashboard and do not use their Admin account as a Buyer or Seller account.

Administrators may manage:

- Users.
- Seller verification.
- Product moderation.
- Marketplace operations.
- Orders.
- Transactions.
- Refunds and disputes.
- Reports.
- Announcements.
- System configurations.
- Administrative permissions.

Administrative access must be assigned through a controlled process and validated by the backend. Administrative sub-roles and permission granularity require a separate approved policy.

---

# 5. USER ROLES AND PERMISSIONS

## 5.1 Dashboard and Account Roles

PANEMU has exactly two primary dashboard experiences:

1. **Admin Dashboard:** available only to accounts with the controlled Admin role. Admin accounts are not Buyer, Farmer, or Reseller accounts.
2. **User Dashboard:** one shared dashboard, header, sidebar, and navigation for Buyer accounts and Seller accounts. Buyer and Seller differences are permissions and feature state, not separate dashboard designs.

A non-admin account may hold Buyer together with an approved Farmer and/or Reseller role. This does not create another dashboard or replace the account's existing roles. A pending or rejected seller application does not grant a seller role or seller permissions.

## 5.2 Role Assignment

Roles must be assigned through controlled backend processes. Admin must not be selectable through public registration or Google initial-role selection. Only an authorized administrator or an explicitly approved provisioning process may grant Admin.

Buyer access is granted by the Buyer role. Farmer and Reseller access requires both:

- The corresponding seller role; and
- A corresponding seller profile whose review status is `approved`.

The application review status is not itself a role. A role record alone must not bypass a pending, rejected, or otherwise ineligible seller profile. Any separate suspension or account restriction must use an explicitly approved policy and backend state; it must not be inferred from `review_status`.

## 5.3 Seller Application and Decision Lifecycle

Farmer and Reseller applications follow the same controlled review lifecycle unless a later approved policy defines a difference:

1. The user submits the applicable seller profile and application.
2. The application is stored as pending and does not grant selling permissions.
3. An authorized Admin reviews the submitted information.
4. Admin approves or rejects the application. A rejection may include a reason.
5. Approval records the decision and grants the corresponding seller role. Rejection does not grant that role.
6. The user can see the application state in the shared User Dashboard. Seller features remain locked until approval.

Each decision must retain its actor, timestamp, outcome, and reason where provided. The current workspace stores `review_status`, `reviewed_at`, `reviewed_by`, and `review_note` on seller profiles, but these fields describe the latest decision and do not by themselves provide an append-only history of every decision. A durable decision history is required; its schema and retention policy must be approved before implementation.

## 5.4 Administrative Roles

The MVP uses a controlled Admin role for access to Admin Dashboard modules. The previously proposed `Super Admin` and `Admin Operasional` permission split is not yet an implemented or approved authorization matrix. Define and approve the permission matrix before enabling differentiated administrative capabilities.

## 5.5 Authorization Requirements

Every protected action must be checked on the backend, independently of whether a control is visible, locked, disabled, or hidden in the frontend.

Examples:

- A Buyer cannot create products, manage seller requests, or access seller-owned records by entering a URL directly.
- A user with a pending or rejected seller application cannot use seller operations.
- A Seller can access only their own store, products, and seller-side requests.
- Admin routes require the Admin role and, when introduced, the specific permission for that operation.
- Buyers cannot access another buyer's private data.
- Sensitive administrative decisions must be attributable and auditable.

Workspace audit note: the current `SellerProductsController` and `SellerManagementController` seller-role helpers check role presence; product ownership is checked separately, and `SellerStoreProfileController` checks the review status of an existing profile. Role-only checks do not prove the profile is approved. Before release, every seller route and action must be verified to enforce both the matching role and approved profile state; add direct-route tests for pending/rejected applications as well as approved Sellers.

---

# 6. PRODUCT SCOPE AND BOUNDARIES

## 6.1 In-Scope

PANEMU includes:

- Authentication.
- User profiles.
- Multi-role accounts.
- Farmer onboarding.
- Seller store management.
- Product management.
- Agricultural product information.
- Marketplace.
- Search and filtering.
- Product detail.
- Shopping cart.
- Checkout.
- Orders.
- Shipping.
- Order tracking.
- Quantity-based pricing.
- Offer and negotiation.
- Seller management.
- Buyer management.
- Administrative management.
- Notifications.
- Midtrans Snap Sandbox integration as the first payment gateway implementation; production processing remains conditional on verified fund flow and approved financial policies.
- Agricultural market information.
- Future AI capabilities.

## 6.2 Out-of-Scope

The following are not part of the initial core implementation unless separately approved:

- Cryptocurrency.
- Blockchain.
- Investment-based agricultural funding.
- Automatic lending.
- Agricultural insurance integration.
- Automatic commission systems without approved business rules.
- Complex machine learning models without validated data.
- Unapproved third-party integrations.
- Automated financial settlement without verified provider support.
- Native mobile applications.
- Flutter application development.

---

# 7. FUNCTIONAL REQUIREMENTS

## 7.1 Authentication and Account Management

PANEMU must provide:

- Registration.
- Login.
- Logout.
- OTP verification.
- Email verification.
- WhatsApp verification, subject to provider availability.
- Password management.
- Password reset.
- Account security management.
- User profile management.
- Account verification status.
- Session management.

### Registration

Users must be able to register an account using the supported registration process.

Registration must collect the required account information.

The registration process must include contact verification before the account is considered fully verified.

### OTP Verification

The proposed OTP specification is:

- OTP consists of 6 digits.
- OTP expires after 5 minutes.
- Maximum 5 verification attempts per OTP.
- OTP is single-use.
- Resending OTP must follow a cooldown period.
- OTP generation and validation must occur on the backend.
- OTP must not be exposed in the frontend.
- OTP must not be stored as plaintext if secure storage can be implemented.
- Rate limiting must be applied.
- OTP delivery must use the selected supported channel.

### Login

Users must be able to log in using the supported login process.

The proposed login security requirement is OTP verification during each login session.

Login OTP must only be sent to verified contact channels.

Email and WhatsApp login delivery are subject to external provider implementation.

### Authentication Architecture

PANEMU uses Laravel web authentication and session-based authentication.

The web application must use Laravel's established authentication and authorization mechanisms.

Sanctum may remain installed if useful for future API functionality, but the web application must not be unnecessarily redesigned as a mobile-first token authentication system.

## 7.2 User Profile

Users must be able to manage:

- Name.
- Contact information.
- Profile image.
- Account information.
- Address information.
- Available account roles.
- Account security settings.

Sensitive information must be protected.
Changes to an email address or WhatsApp number must not become active until the new contact destination has been verified by OTP. The existing verified contact remains active if delivery or verification fails.

## 7.3 Farmer Onboarding

Farmers must be able to establish their seller profile.

The onboarding process may include:

- Store name.
- Store description.
- Store location.
- Contact information.
- Store profile image.
- Seller verification information.
- Agricultural business information.

Seller verification requirements must be defined before implementation.
New farmer and reseller seller applications require administrator review. A pending application must not grant seller permissions; the corresponding seller role is granted only after approval.

## 7.4 Seller Store Management

Farmers must be able to manage:

- Store name.
- Store description.
- Store location.
- Store image.
- Store contact information.
- Store status.
- Store availability status must be either active or holiday, with an optional holiday note.
- Store information.
- Seller settings.

Changes to a seller's WhatsApp number or business email must only become active after OTP verification of the new destination.

Public store profiles must only expose approved public information.

## 7.5 Homepage

The homepage must provide:

- PANEMU branding.
- Search functionality.
- Product categories.
- Product discovery.
- Featured products.
- Agricultural product recommendations.
- Wholesale discovery.
- Nearby product discovery where supported.
- Marketplace navigation.
- User account navigation.
- Cart access.
- Seller entry point.
- AI product recommendation entry point for buyers and resellers.
- Responsive layout.

Homepage content must be driven by actual application data where applicable.

Static placeholder data must not be presented as actual marketplace activity.

Prototype and seed data must be clearly identified as illustrative. When operational data is unavailable, the application must show an appropriate empty state rather than invented statistics, prices, ratings, shipping costs, or delivery estimates.

## 7.6 Marketplace

The marketplace must allow users to browse agricultural products.

The marketplace must support:

- Product cards.
- Product images.
- Product names.
- Product prices.
- Product availability.
- Seller information.
- Product location.
- Quantity information.
- Wholesale indicators.
- Product categories.
- Product search.
- Filters.
- Sorting.

The marketplace must prioritize relevant agricultural information.

## 7.7 Product Categories

PANEMU must support agricultural product categorization.

The approved initial MVP categories are:

- Sayuran.
- Buah-buahan.
- Beras dan biji-bijian.
- Umbi-umbian.
- Rempah.
- Komoditas pertanian lainnya.

MVP categories use a flat structure and may be activated, deactivated, and ordered by authorized administrators. New categories require approval.

## 7.8 Product Management

Farmers must be able to:

- Create products.
- Edit products.
- View products.
- Manage product images.
- Manage stock.
- Manage prices.
- Manage product descriptions.
- Manage product availability.
- Manage quantity-based pricing.
- Manage product expiration.
- Republish expired listings where eligible.

### Product Information

Products may contain:

- Product name.
- Category.
- Description.
- Product images.
- Unit of measurement.
- Price.
- Stock quantity.
- Minimum purchase quantity.
- Product quality or grade.
- Harvest information.
- Product location.
- Availability.
- Shipping information.
- Listing status.
- Listing expiration date.

Reseller listings must belong to a reseller store profile and follow the same product moderation process as farmer listings.

For MVP publication, the required product fields are name, category, description, at least one product image, unit, price per unit, and stock quantity.

The seller may configure a minimum purchase quantity for each product. The default minimum is one selected unit.

### Agricultural Product Information

PANEMU should support information relevant to agricultural products.

Potential fields include:

- Harvest date.
- Quality grade.
- Product condition.
- Packaging.
- Unit of measurement.
- Quantity availability.
- Minimum purchase quantity.
- Seller location.
- Pickup availability.

These fields must be implemented only when their definitions and validation rules are established.

## 7.9 Product Detail

Product detail pages must provide:

- Product images.
- Product name.
- Product description.
- Price.
- Quantity-based pricing where applicable.
- Stock information.
- Minimum purchase quantity.
- Seller information.
- Product location.
- Product quality information.
- Product availability.
- Shipping information.
- Purchase controls.
- Offer controls where supported.
- Seller contact or chat access where supported.

Product detail information must be consistent with the actual product database.

## 7.10 Product Search and Filtering

Search must allow users to discover products.

Search may support:

- Product name.
- Category.
- Location.
- Price range.
- Product availability.
- Seller.
- Quantity.
- Quality or grade.
- Retail or wholesale availability.

Filtering and sorting must be based on actual data.

## 7.11 Nearby Search

PANEMU may provide nearby product and seller discovery.

Nearby search may use:

- User location.
- Seller location.
- Product location.
- Distance.
- Geographic filtering.

The geographic provider must be selected before implementation.

PANEMU must not expose users' precise location unnecessarily.

## 7.12 Shopping Cart

Buyers must be able to:

- Add products to cart.
- View cart.
- Modify quantity.
- Remove products.
- View subtotal.
- Review product prices.
- Review applicable quantity-based pricing.
- Proceed to checkout.

### Cart Validation

The system must validate:

- Product availability.
- Product listing status.
- Stock availability.
- Minimum purchase quantity.
- Quantity-based pricing.
- Product price.
- Seller availability.

Cart data must not be treated as the final transaction price.

Prices and stock must be revalidated during checkout.

Cart items remain in the cart while a checkout is awaiting payment. Items linked to an active checkout must not be included in another checkout or changed in a way that alters that checkout's snapshot. After payment is verified as successful, only the cart items linked to that checkout are removed. A failed, expired, or cancelled unpaid checkout leaves its items in the cart and makes them eligible for a new checkout after revalidation.

An offer-originated checkout uses the approved agreement snapshot, not cart prices or quantities, and does not copy or consume cart rows. While such a checkout is active, the same buyer cannot start another checkout for the same seller, product, and unit through either purchase path; apply the same check in reverse when a cart checkout is active. Matching cart items remain in the cart and require the buyer to review and confirm them as a separate purchase after the active checkout ends.

## 7.13 Checkout

Checkout must provide a structured purchasing process.

Checkout has two entry paths that converge on the same validation, transaction snapshot, stock reservation, order management, and Midtrans Snap payment flow:

- Direct purchase: marketplace → cart → checkout → payment. The cart checkout may include products from multiple sellers.
- Negotiated purchase: messages and negotiation → agreement approved by both buyer and seller → continue to payment → checkout → payment. The initial negotiated checkout supports one seller and uses only the agreed request items.

The negotiated path must not use a separate payment or order-creation system. Checkout must confirm the agreement is still valid, the agreed product and seller identities match the request, and the agreed price, quantity, and unit match the immutable agreement snapshot. It must also revalidate product publication/moderation and active-listing status, available stock after active reservations, and the applicable MOQ. A negotiated price does not silently change the catalog price or bypass MOQ. Reject the complete checkout with a clear, product-specific reason if any check fails; do not create partial seller orders or reservations. The seller must confirm the shipping method, final fee, and estimated timing before payment is available.

The checkout process must include:

- Product review.
- Quantity validation.
- Address selection.
- Seller-specific shipping method and fee confirmation, where applicable.
- Payment method selection.
- Order confirmation.
- Transaction summary.

One checkout may contain products from multiple sellers. It creates one parent checkout transaction and one seller order per seller. Each seller order has its own item snapshot, subtotal, confirmed shipping method and fee, and total. Buyers make one payment for the consolidated checkout total.

All products must pass checkout validation before any seller order or stock reservation is created. Validation includes current moderation and publication status, listing active period, available stock after active reservations, minimum purchase quantity, current price, seller identity and eligibility, and applicable purchase terms. If any product fails, reject the whole checkout, create no partial order or reservation, and identify the affected product and reason.

Direct cart checkout requests shipping confirmation from every seller represented in the cart; negotiated checkout requests confirmation from the agreement's seller. Neither checkout is payable until all required sellers have confirmed the shipping method, final fee, and estimated timing. Each seller has one hour from the shipping-confirmation request to respond. No stock is reserved during this period. If a seller does not confirm before the deadline, the checkout cannot proceed and its cart associations are released; cart items remain unchanged.

Checkout requires a non-empty address in the buyer's User Profile. The address is copied into the checkout snapshot when checkout starts; later profile edits must not change an existing checkout.

After all shipping details are confirmed, the system revalidates the products, prices/agreement, sellers, MOQ, and available stock, finalizes the checkout total, and atomically reserves all required stock for 30 minutes. A reservation is not available to another checkout. Prices and seller-confirmed shipping fees are stored as transaction snapshots. If validation or reservation of any item fails, the whole database operation is rolled back and no payment is available.

## 7.14 Order Management

PANEMU must provide buyer and seller order management.

An order is a seller-specific part of a parent checkout transaction, with an approved order lifecycle and historical item, price, shipping, and seller snapshots. A parent checkout may have multiple seller orders, but each seller order belongs to exactly one seller. Seller order fulfillment and shipping status progress independently. A purchase request is a separate buyer-to-seller request and must not be reported or labeled as an order, payment, or completed transaction.

Buyers must be able to:

- View orders.
- View order details.
- View order status.
- Track orders.
- Cancel orders when eligible.
- Submit issues when eligible.

Sellers must be able to:

- View incoming orders.
- View order details.
- Confirm or process orders according to approved workflow.
- Update fulfillment status.
- Manage shipping.
- Respond to order issues where supported.

Orders must preserve transaction snapshots. A seller may access only their own seller order and its items; only the buyer who owns the parent checkout and authorized administrators may access the complete multi-seller checkout.

## 7.15 Order Lifecycle

The order lifecycle must describe seller-order state only. Each seller order progresses independently. Payment, fulfillment, refund, settlement, and payout are distinct records or lifecycles and must not be combined into an order status. The exact transition rules and actors must be approved before implementation.

The proposed order lifecycle is:

1. Order created.
2. Seller processing.
3. Shipment or pickup preparation.
4. Shipped or ready for pickup.
5. Delivered or received.
6. Completed.

Possible order outcomes include cancelled or rejected, subject to approved transition rules. An unpaid checkout that fails, expires, or is cancelled must not be treated as a paid order; the corresponding seller orders must not enter fulfillment and must transition or be voided only under the approved order rules. Payment failure, refund, and dispute are separate records and states, not order statuses. Valid transitions, actors, inventory effects, and notifications must be defined before implementation.

The workspace currently has `purchase_requests` with `pending`, `accepted`, `rejected`, `completed`, and `cancelled` statuses. This is a purchase-request workflow; it is not evidence that the order lifecycle or payment workflow is implemented.

## 7.16 Quantity-Based Pricing (Tier Pricing)

PANEMU must support quantity-based pricing for eligible products.

The MVP uses one retail price per product unit. A seller may optionally set one wholesale price and its minimum purchase quantity. The wholesale threshold must be higher than the product's regular minimum purchase quantity, and the wholesale price must be lower than the retail price.

Multiple quantity-based pricing tiers remain deferred to Phase 2. In Phase 2, sellers may define pricing tiers based on purchase quantity.

Example:

| Quantity      | Price per unit |
| ------------- | -------------: |
| 1–9 kg        |       Rp10.000 |
| 10–49 kg      |        Rp9.000 |
| 50 kg or more |        Rp8.000 |

The example is illustrative only.

### Tier Pricing Rules

The rules below apply to Phase 2 multi-tier pricing:

The system must:

- Validate pricing tier ranges.
- Prevent invalid quantity ranges.
- Prevent overlapping ranges.
- Validate tier prices.
- Calculate the applicable price correctly.
- Preserve the price used during the transaction.
- Revalidate the pricing during checkout.

Tier range, overlap, and price-ordering rules must be approved before Phase 2 implementation.

## 7.17 Offer and Negotiation

PANEMU must support buyer and seller price negotiation for eligible products.

Negotiation may include:

- Buyer offer.
- Seller acceptance.
- Seller rejection.
- Seller counteroffer.
- Buyer acceptance.
- Buyer rejection.
- Offer expiration.

### Offer Rules

Offers must:

- Be associated with the appropriate product and seller.
- Include the offered price and quantity.
- Have a defined status.
- Preserve negotiation history.
- Require approval by both buyer and seller before the buyer can continue to checkout.
- Preserve the agreed product, seller, price, quantity, and unit as an immutable snapshot.
- Revalidate the agreement and its product, seller, price, quantity, unit, stock, and applicable MOQ before checkout.
- Avoid modifying existing transaction snapshots.
- Have defined expiration behavior.

Negotiated pricing must not automatically become a permanent product price.

After both parties approve an agreement, the buyer may use “Continue to Payment” to start the shared checkout flow. Approval records an agreement; it does not itself create an order, checkout, or payment, and it does not mean payment succeeded. The agreement remains valid for 24 hours from the second party's approval (`responded_at`); checkout must reject an agreement after that deadline. The resulting checkout references the accepted offer/agreement. The Purchase Request remains a separate request/negotiation record and is never converted into an order.

Only one active checkout may be created from an agreement. Repeated requests while that checkout is active must return or refer to the existing checkout and must not create another checkout, seller order, reservation, or successful payment.

## 7.18 Chat and Communication

PANEMU may provide buyer and seller communication.

Chat may support:

- Buyer and seller conversations.
- Product-related discussions.
- Order-related discussions.
- Offer negotiations.
- Notifications.
- Conversation history.

The approved MVP chat workflow is non-real-time and supports product-related conversations between the buyer and the product's seller. Pending offers may include a unit price and quantity, expire 24 hours after submission, and preserve counteroffer history. Once the other party accepts, the resulting agreement remains valid for 24 hours from that acceptance.

Chat must not expose unauthorized conversations.

## 7.19 Wishlist

Buyers may save products to a wishlist.

Wishlist functionality is not a critical dependency for the initial core marketplace.

## 7.20 Notifications

PANEMU must provide notifications for relevant events.

Potential notification events:

- OTP delivery.
- Account verification.
- Order creation.
- Payment confirmation.
- Order status updates.
- Shipping updates.
- Offer updates.
- Product expiration.
- Product republishing.
- Refund status.
- Dispute status.
- Seller verification.

Notification delivery channels may include:

- In-app notifications.
- Email.
- WhatsApp.

External notification channels are subject to provider implementation.

## 7.21 Reviews

Buyers may submit reviews for eligible transactions.

Review requirements:

- Reviews must be linked to eligible completed orders.
- Reviews must follow approved eligibility rules.
- Reviews must not be fabricated.
- Reviews may be moderated.
- Review moderation must not silently modify historical review content.
- Review-related administrative actions must be logged where appropriate.

## 7.22 Shared User Dashboard

Buyer and Seller accounts use one shared User Dashboard, with the same page structure, header, sidebar, and navigation. PANEMU must not create separate Buyer and Seller dashboards.

The shared dashboard must:

- Show Buyer features only when the user has the required Buyer permission.
- Keep Seller feature groups visible to Buyers and seller applicants in a clearly locked state until the corresponding application is approved.
- Explain the seller application and Admin approval requirement when a user selects a locked Seller feature. Where applicable, the explanation may link to the existing application flow; it must not perform a seller operation.
- Show pending or rejected application status honestly. Pending or rejected status must not activate a seller role or unlock seller operations.
- Enable Seller features only when both the corresponding Seller role and the profile's approved status are valid.
- Keep Admin-only screens and navigation out of the User Dashboard.
- Send Buyers, approved Sellers, and seller applicants to the marketplace homepage after authentication. Keep the shared User Dashboard available from the Tools navigation.

The shared dashboard may show only purchasing, application, account, notification, product, store, or request data supported by implemented routes, permissions, and real data. Unimplemented orders, wishlist, earnings, payouts, analytics, or other destinations must not be presented as working links. A locked item must not bypass backend authorization.

## 7.23 Seller Features Within the Shared User Dashboard

Seller features are sections of the shared User Dashboard, not a separate Seller Center or dashboard.

Potential Seller sections include:

1. Seller application and approval status.
2. Products and inventory.
3. Seller-side purchase requests or orders, using the correct term for the implemented workflow.
4. Offers.
5. Store profile.
6. Shipping and fulfillment.
7. Finance and payouts.
8. Analytics and settings.

The menu can show approved Seller features as available and other Seller features as locked or unavailable. Each operation requires its own implemented route, backend authorization, and data source. Items without those prerequisites must not appear as functional destinations.

## 7.24 Shipping Management

PANEMU must support shipment-related order management.

Potential shipping options:

- Seller-managed delivery.
- Buyer pickup.
- Third-party logistics.

For MVP, shipping is coordinated manually through seller-managed delivery or buyer pickup. Before payment, every seller in the checkout must confirm the shipping method, final fee, and estimated timing for that seller order. No seller's unconfirmed fee may be treated as zero or replaced with a sample amount. The buyer sees the combined item subtotal and all seller-specific shipping fees before confirming the single checkout payment.

The checkout remains non-payable until all seller confirmations are received. Each seller must respond within one hour of the request. Stock is not reserved while shipping confirmation is pending. After all confirmations, checkout revalidates and finalizes; the 30-minute stock reservation and payment deadline begin at that point. If the seller deadline passes, the checkout expires and cart items remain available for a new checkout.

The MVP must not claim PANEMU-operated delivery, automatic shipping rates, external logistics integration, or real-time tracking.

Shipping functionality may include:

- Shipping method.
- Shipping status.
- Shipping information.
- Tracking information where available.
- Shipment confirmation.
- Delivery confirmation.

Shipping provider integration must not be assumed until approved.

## 7.25 Order Tracking

Order tracking must provide relevant transaction and shipping status information.

Tracking may include:

- Order status.
- Shipment status.
- Tracking number.
- Shipping provider.
- Shipment updates.
- Delivery confirmation.

MVP tracking information is limited to seller-confirmed order and shipment updates. External logistics tracking integration is deferred until a provider is approved.

## 7.26 Payment Gateway

Midtrans Snap is the approved gateway for the initial integration, which must begin in Sandbox. For a multi-seller checkout, the consolidated buyer payment is received through PANEMU's merchant account. These funds are transaction funds to be accounted for, not automatically PANEMU revenue. This decision does not approve settlement or payout operations.

One parent checkout has one consolidated payment amount covering all seller-order subtotals and confirmed shipping fees. A checkout must not be marked paid until a verified server-to-server notification confirms payment. A browser redirect or callback is informational only and must never establish payment success. A checkout may have no more than one successful payment, even if it has multiple payment attempts or repeated provider notifications.

### Order, Payment, Fulfillment, Refund, Settlement, and Payout Definitions

These are separate business records and lifecycles. One status must not be used as a substitute for another:

- **Checkout transaction:** the buyer's parent transaction containing the complete multi-seller checkout, consolidated snapshot total, currency, and payment deadline.
- **Seller order:** one seller's portion of a checkout transaction, with its own item and shipping snapshots and independent fulfillment lifecycle.
- **Payment:** a Midtrans Snap payment attempt linked to the parent checkout transaction, with its provider-verified state. The consolidated payment is received through PANEMU's merchant account; receipt does not by itself make the whole amount PANEMU revenue or mean seller funds have been paid out. A seller order is not paid merely because a browser returns to a success page.
- **Shipping/Fulfillment:** seller or approved provider handling of preparation, dispatch, pickup, and delivery. A shipment status does not establish payment or order completion by itself.
- **Refund:** an authorized reversal or return of an amount against an actual payment, subject to provider capabilities and the approved refund policy.
- **Seller entitlement:** the amount attributable to a seller, recorded separately for each seller order and its transaction outcome. It is an amount to account for, not proof of settlement or payout; its eligibility calculation and timing remain open.
- **Settlement:** the provider-defined transfer/reconciliation of collected funds. Its mechanics and schedule for PANEMU's merchant account remain open; settlement is not the same as buyer payment confirmation or seller payout.
- **Payout:** a future, separately governed transfer of a seller's recorded entitlement. It must not be inferred from order totals or merchant-account receipt, and no automatic transfer is approved.

`purchase_requests` in the current workspace are requests between a buyer and seller. They are not an order, payment, shipment, refund, settlement, or payout record.

Payment lifecycle requirements:

- `pending`: the provider has not reported a terminal result; the stock reservation remains active only until its 30-minute deadline.
- `successful`: a verified provider notification confirms the exact checkout reference and amount; confirm all reservations and enable the independent seller orders for fulfillment atomically.
- `failed`: a verified terminal failure releases the reservations and makes the checkout non-payable. The cart remains intact; the buyer must begin a new checkout and repeat validation.
- `expired`: the payment or checkout reached its deadline; release reservations and retain the cart items. A new checkout is required.
- A provider-confirmed success received after the reservation has been released is recorded as a late payment and sent to reconciliation. Do not automatically consume stock, confirm fulfillment, or create a stock-deficient paid order. Keep the affected seller orders on hold until an approved operational resolution is completed.

Every webhook must have its signature verified, match the expected provider reference and exact amount/currency, and be applied idempotently. Repeated or out-of-order notifications must not duplicate stock changes, create multiple successful payments, or regress a terminal state. Preserve payment event history without retaining unnecessary sensitive payload data.

Reserve and release all products in a checkout atomically. Concurrent checkouts must serialize inventory decisions for the affected products (for example, through consistent database row locking) and calculate available stock as recorded stock less active, unexpired reservations. On verified success, confirm reservations and decrement stock exactly once. If payment fails, expires, or an unpaid checkout is cancelled, release reservations exactly once.

Keep calls to Midtrans outside database transactions that hold inventory locks. If a provider request times out with an unknown outcome, reconcile the provider reference before starting another attempt; do not assume failure or create a second successful charge. A late success after reservation release requires reconciliation and must not be treated as an ordinary paid checkout.

The initial Sandbox integration must use server-side credentials. A Midtrans Snap checkout for multiple seller orders is one buyer payment received through PANEMU's merchant account. Record each seller's entitlement separately against that seller order and its transaction outcome; do not treat the consolidated payment amount as PANEMU income or infer a seller payout from it. PANEMU must not assume that Snap automatically splits or routes funds to each seller. No transfer or automated payout is approved.

Production payment processing must not be enabled until the provider capabilities, settlement/payout arrangements, refund and cancellation rules, and reconciliation controls have been verified and approved. Sandbox payment results must be clearly identified as non-production.

## 7.27 Financial Management

PANEMU may provide seller financial management.

Potential features:

- Sales summary.
- Transaction history.
- Seller earnings.
- Payment history.
- Payout history.
- Withdrawal requests.
- Payout settings.

### Financial Rules

Financial management must:

- Preserve transaction records.
- Preserve payment records.
- Preserve financial history.
- Avoid arbitrary balance modifications.
- Avoid deleting financial records.
- Maintain reconciliation capability.
- Restrict financial operations to authorized users.
- Record relevant administrative actions.

Seller entitlements must be traceable to their seller orders and relevant transaction outcomes. Seller payout mechanisms must be verified and separately approved before implementation; recording an entitlement does not provide or imply a payout feature.

A PANEMU internal balance must not be treated as an actual bank account or legally equivalent stored-value wallet without an approved financial model and appropriate provider/legal validation.

No PANEMU commission or buyer service fee is currently approved; do not charge one without explicit approval. Seller balances and payout features remain deferred until their business and provider rules are approved. Any payment-provider or transaction fee must not be invented, charged, or shown to the buyer until its applicability and amount are verified and approved.

## 7.28 Refund and Dispute Management

PANEMU may support refunds and disputes.

Refund and dispute management is deferred to Phase 2. The MVP must not promise a product-quality guarantee, replacement, automatic refund, or refund to a PANEMU internal balance.

Potential scenarios:

- Payment failure.
- Order cancellation.
- Product unavailable.
- Product not received.
- Product damaged.
- Product mismatch.
- Buyer or seller complaint.
- Shipping issue.

Refund and dispute processes must include:

- Issue submission.
- Evidence submission where applicable.
- Review.
- Decision.
- Status tracking.
- Resolution.
- Record preservation.

Refund authorization must follow approved business rules.

Refunds must not be initiated arbitrarily.

Refund amounts must be validated against actual transaction records and payment provider capabilities.

## 7.29 Admin Dashboard and Modules

The Admin Dashboard is the separate administrative experience. Only an authenticated account with the controlled Admin role may access it. It must not use the shared User Dashboard or expose Admin routes through marketplace navigation.

After successful authentication, Admin is directed to the Admin Dashboard; Buyer, approved Seller, and seller applicants are directed to the marketplace homepage. They can open the same shared User Dashboard through the Tools navigation. This rule applies to email/password login after required OTP verification, OTP completion, and Google OAuth. Admin accounts are not treated as Buyer or Seller accounts.

The Dashboard Admin reference HTML is a visual reference, not a source of business data or approved functionality. Preserve its broad visual hierarchy—administrative sidebar/header, overview cards, task area, activity area, and responsive layout—where compatible with PANEMU's existing design system. Every visible operational value must come from an identified live source. Do not copy its sample values, sample names, fake activity entries, or toast-only actions into production.

### 7.29.1 Admin Module Scope and Readiness

“Available” below means that a specific backend workflow exists in the current workspace; it does not mean every item in the design is complete. MVP status follows the approved MVP scope in Section 18. The list of modules does not authorize implementation of every module in MVP.

| Module | Purpose, access, and information | Operations and backend dependency | MVP / current readiness |
|---|---|---|---|
| **Overview** | Give Admin an operational snapshot. Admin only. May show live user, approved seller, active product, pending seller application, and pending product-review counts when definitions below are met. | Read-only aggregates and links to implemented queues. Requires Admin authorization and reliable queries. Order/payment metrics are not shown unless separately approved with reviewed definitions and data handling. | Admin dashboard is in approved MVP scope. The workspace has a live dashboard scaffold; only the metrics and queues described as available below are displayed. |
| **User Management** | Support authorized review of user accounts, roles, and verification state. Admin only, with permission checks for sensitive actions. | Listing/details may read `users`, `roles`, `user_roles`, and verification fields. Restriction, suspension, role-change, or account-status operations require approved policy and backend support; no such admin management workflow is currently available. | User management is in the approved MVP list; it needs development. Account-status and restriction rules require owner approval. |
| **Seller Management and Applications** | Review Farmer and Reseller applications and show their current review status. Admin only. | List pending profiles; approve/reject with an attributable decision; approval grants only the corresponding seller role. Current workspace supports application listing and approve/reject, using `farmer_profiles`/`reseller_profiles` review fields and `roles`/`user_roles`. Full append-only decision history is not available. | Seller verification is in approved MVP scope. Application review is available in the workspace; durable decision history and any broader seller-management operations need development. |
| **Product Management** | Review product listings and their moderation status from the existing Admin Management Produk menu. Admin only. | Provide Semua Produk, Menunggu Persetujuan, Disetujui, and Ditolak tabs; review product details; allow approval or rejection with a required rejection reason. Keep `products.moderation_status` separate from listing lifecycle `products.status`; record each decision's Admin, outcome, reason, and timestamp in moderation history. Notify the seller through in-app notifications when available. | Product review and decision workflow are implemented in the workspace. |
| **Order Management** | Monitor actual confirmed orders and approved order lifecycle. Admin only. | The workspace has checkout/order records, item snapshots, order status history, and buyer/seller access controls. `purchase_requests` remain a separate request/negotiation record and must not be relabeled as orders. | The order backend is available; Admin order monitoring and its operational scope are not implemented. Do not imply that Purchase Requests are orders. |
| **Transactions and Payments** | Monitor checkout-linked payment attempts and provider-verified states. Admin only with narrowly assigned permissions. | The workspace has Midtrans Snap Sandbox payment creation, signed webhook verification, amount/currency checks, and idempotent payment-event records. These do not implement settlement, refunds, payouts, or an Admin monitoring workflow. | Payment/transaction monitoring remains separate from the approved Sandbox integration and is not automatically part of the Admin Dashboard MVP. Production payment metrics and actions remain unavailable until fund flow and business policies are verified. |
| **Reports and Analytics** | Provide reports whose definitions and source records are stable. Admin only. | Requires metric definitions, reliable historical records, period/time-zone rules, and validated calculations. Sales, GMV, revenue, and transaction trends cannot be derived from current product stock, listing history, or purchase requests. | Advanced reporting/analytics is deferred. Basic operational counts may be shown only under Overview using the mapping below. |
| **Platform Settings** | Manage approved platform configuration. Admin only; sensitive settings require a specifically authorized role. | Requires an approved settings inventory, permission matrix, safe change workflow, and audit trail. No platform settings module or Admin permission matrix is available in the workspace. | Not decided for MVP. Do not enable configuration controls until the owner approves their scope and authorization rules. |

#### Release Grouping

- **Approved MVP targets:** Overview, User Management, Seller Management and Applications, Product Management/Moderation, and Order Management/monitoring. Their current backend readiness is stated in the module table; inclusion in MVP does not mean they are already implemented.
- **Next development / deferred:** advanced reports and analytics, refunds and disputes, seller financial operations, payouts, and advanced administrative operations remain post-core work according to the existing roadmap and dependency gates.
- **Requires a separate owner decision before scope is committed:** Admin payment/transaction monitoring and platform settings, including their permissions, operational actions, and data definitions. The Midtrans Snap Sandbox integration is approved; production processing remains conditional on end-to-end fund-flow verification.

### 7.29.2 Admin Dashboard Metric and Data-Source Map

The following mapping is based on the migrations, models, and current controllers inspected in the workspace. A metric marked “data available” does not imply that its Admin screen or action is implemented.

| Metric or reference component | Business definition and calculation | Confirmed source and fields | Period/filter | Backend availability and status |
|---|---|---|---|---|
| **Total users** | Count user accounts: `COUNT(users.id)`. Do not exclude accounts by an assumed active/suspended state; no such account-status field was found. | `users.id`, `users.created_at` | All time for the snapshot; optional date range only if explicitly labeled. | Data available; may be displayed after Admin overview implementation. |
| **Buyer accounts** | Count distinct users associated with role slug `buyer`; this includes users who also have another permitted non-Admin role and is not an exclusive “Buyer-only” count. | `users`, `user_roles.user_id`, `user_roles.role_id`, `roles.slug` | All time for the snapshot. | Data available; may be displayed with the definition above. |
| **Approved Seller accounts** | Count distinct users with an approved Farmer or Reseller profile and the corresponding assigned role. Do not count pending applications as Sellers. | `farmer_profiles.user_id/review_status`, `reseller_profiles.user_id/review_status`, `user_roles`, `roles.slug` | Current snapshot; optionally split by Farmer/Reseller. | Data available; may be displayed after query semantics are tested. |
| **Pending Seller applications** | Count pending Farmer and Reseller profile applications separately; total is the sum of those two queues, not a count of active Sellers. | `farmer_profiles.review_status`, `reseller_profiles.review_status`, both with `created_at` | Current queue; date filter only when explicitly requested. | Data available. Seller application review workflow is available; decision-history limitations are documented above. |
| **Active product listings** | Count listings currently eligible to appear in the marketplace: approved moderation status, published listing status, non-null publication time, unexpired listing, stock at least the minimum purchase quantity, and an active category where that marketplace rule applies. | `products.moderation_status`, `products.status`, `published_at`, `expires_at`, `stock_quantity`, `minimum_purchase_quantity`; `categories.is_active` | Current snapshot. | Data available; metric can be calculated. |
| **Products pending moderation** | Count products whose moderation status is `pending_review`. This is a moderation queue count, not active inventory. | `products.moderation_status` | Current queue; optional submission date range after approved. | Data available; Admin review/approve/reject actions are implemented. |
| **New users** | Count users created within the selected period, using an inclusive start and exclusive end in the approved application time zone. | `users.created_at` | Period must be shown explicitly (for example, today). | Data available; time-zone/display convention needs confirmation. |
| **Products published** | Count products with `status = published` and `published_at` within the selected period. It measures publication, not sales or stock movement. | `products.status`, `products.published_at` | Explicit period and application time zone. | Data available; metric can be calculated. |
| **Total orders / latest orders** | Count or list confirmed order records only. | `checkout_transactions`, `orders`, and `order_items`; `purchase_requests` is a different workflow. | Admin display and any period/filter rules require approved scope. | Transaction records are available; an Admin order-monitoring screen is not approved/implemented. Do not substitute purchase requests. |
| **Successful/cancelled transactions** | Count payments by provider-verified payment state, linked to valid orders; exact statuses must come from the approved provider contract. | `payments` and `payment_transactions` capture Midtrans Sandbox attempts and verified webhook events. | Admin display and period rules require approved scope; settlement is not inferred from payment success. | Payment records are available; Admin transaction monitoring is not approved/implemented. |
| **GMV / nilai transaksi** | Requires an approved definition of included orders, currency, cancellations, partial fulfillment, refunds, and time basis. It must not be called platform revenue. | Checkout/order/payment records exist; `purchase_requests.total_amount_idr` is not a paid transaction record. | Requires approved definition, event date, and period rules. | Not available for Admin display; definition requires owner decision. |
| **Shipment/fulfillment status** | Count or list shipment records by approved fulfillment status, separately from order/payment status. | No shipment model/table or provider integration was found. | Depends on the approved fulfillment workflow and event timestamps. | Not available; manual coordination requirements do not constitute a shipment-tracking data source. |
| **Refunds awaiting review** | Count actual refund records in an explicitly defined review state. | No refund model/table or refund workflow was found. | Not applicable. | Not available; refund workflow is deferred and provider capability must be verified. |
| **Settlement status** | Report provider-confirmed settlement/reconciliation records for collected payments; never infer settlement from a buyer-paid state. | No settlement model/table or verified provider settlement workflow was found. | Provider settlement period and reconciliation rules are not defined. | Not available; requires provider/business verification and an approved data model. |
| **Seller payout status** | Report actual authorized payout records to sellers; never infer a payout from GMV, order value, or settlement. | No payout model/table or approved payout workflow was found. | Requires approved payout states and provider timing. | Not available; payout rules and provider capabilities require approval. |
| **Disputes / complaints** | Count actual dispute or complaint records in defined states. | No dispute/complaint model/table or workflow was found. | Not applicable. | Not available; policy and data model require approval. |
| **Pending purchase requests** | If shown, count records in `purchase_requests` where `status = pending`, labeled “Permintaan pembelian menunggu respons,” never “orders” or “transactions.” | `purchase_requests.status`, `created_at`; `PurchaseRequest` model | Current queue or explicit date range. | Data available, but an Admin queue/action is not currently implemented. Showing it in Admin overview requires owner approval. |
| **Admin task total** | Must be the total of explicitly defined, actionable queues; do not sum informational or unavailable queues. | No single task table or approved queue definition. Individual seller/product queues have separate sources. | Current queues only after each action exists. | Requires decision; do not show a fabricated combined task number. |
| **Admin activity feed** | List real administrative actions with actor, action, target, timestamp, and result. | No `admin_activity_logs` table/model was found. Seller profile fields `reviewed_at`, `reviewed_by`, and `review_note` store only the latest review state; purchase-request history is not an Admin audit feed. | Latest records after an append-only event source exists. | Not available. Audit source and retention require approval and implementation. |
| **Admin notifications** | Count/list notifications specifically generated for real Admin events. | A generic `notifications` table exists (`notifiable`, `type`, `data`, `read_at`, timestamps), but an Admin event contract/source was not established. | Based on real notification timestamps after event mapping exists. | Requires event/source mapping; do not use a hard-coded badge count. |

### 7.29.3 Dashboard Data States and Interaction Rules

Every dashboard component must distinguish:

- **Data available:** show the value calculated from the documented source and formula.
- **No records:** show a real zero or empty state because the source query succeeded and returned no records.
- **Feature/source unavailable:** state that the metric or action is not available because its backend/data source is not implemented. Do not display zero as a substitute.
- **Load error:** state that data could not be loaded; record the error according to application logging and provide retry only when a real retry path exists.
- **Loading:** show a loading state while the real query is pending where the UI architecture requires one.

Graphs require verified historical records, an explicit aggregation formula, a period definition, and a clear time zone. A chart must not be rendered from hard-coded demo arrays as if it were current data. Activity items and notification badges must come from real recorded events. A toast is only feedback; it is not proof that a backend operation succeeded. A button or menu item must call a real authorized action or be visibly unavailable without a fake link or success toast.

## 7.30 User Management

Administrators may manage users according to their permissions.

User management may include:

- User listing.
- User details.
- Account status.
- Account restrictions.
- Role information.
- Verification status.

Administrative changes must follow authorization rules.

The workspace has user identity, role assignment, and verification fields, but no Admin user-list/detail/restriction workflow or account-status field. Account suspension, restrictions, and role changes require approved business rules, permissions, and audit behavior before implementation.

## 7.31 Seller Verification

Administrators may review seller verification information.

Verification must include:

- Verification submission.
- Verification review.
- Verification status.
- Approval.
- Rejection.
- Additional information requests where applicable.

Sensitive verification documents must be stored securely.

Unauthorized users must not access verification documents.

The current workspace supports pending Farmer/Reseller application lists and approve/reject decisions. `review_status`, `reviewed_at`, `reviewed_by`, and `review_note` hold the latest decision; a complete append-only decision history is not currently available and must be designed before implementation.

## 7.32 Product Moderation

Administrators may review products.

Moderation may include:

- Product review.
- Product approval.
- Product rejection.
- Product suspension.
- Product reporting.
- Moderation history.

Use a moderation status separate from the listing lifecycle status and expiration timestamps. New products start at `pending_review`; only approved listings may appear in the marketplace, and then only while they satisfy the published listing, expiration, stock, and active-category rules. Approval starts the existing seven-day listing period; rejection requires a reason.

Every approval or rejection must retain the Admin actor, decision, timestamp, and rejection reason where applicable in preserved moderation history. Send the seller an in-app notification when that notification channel is available.

## 7.33 Order and Transaction Administration

Administrators may monitor transactions and order issues.

Order administration requires an actual order workflow. Payment administration requires separate provider-verified payment records. Purchase requests must not be treated as orders or payments.

Administrative functions must be restricted.

Administrators must not:

- Arbitrarily mark payments as paid.
- Modify historical transaction amounts without an authorized correction process.
- Delete financial history.
- Arbitrarily modify seller balances.
- Erase audit records.
- Perform unauthorized refunds.

## 7.34 Reports and Analytics

PANEMU may provide marketplace reports.

Potential reports:

- Product sales.
- Order volume.
- Seller performance.
- Buyer activity.
- Transaction history.
- Product availability.
- Marketplace activity.

Reports must be based on actual data.

The system must not present fabricated analytics as actual performance.

Only metrics with an approved definition, verified source data, and tested calculation may be released. Historical sales, GMV, revenue, payment success, refunds, and seller-performance reports remain unavailable until their transaction sources and business definitions are approved and implemented.

## 7.35 Market Price Information

PANEMU intends to provide agricultural price information.

Price information may include:

- Product.
- Location.
- Price.
- Unit.
- Market.
- Date.
- Source.
- Product quality or grade where available.

Price comparisons must preserve context.

Price information must not be misleading.

The external data provider and data collection mechanism must be approved before implementation.

## 7.36 Announcement Management

Administrators may publish marketplace announcements.

Announcements may be displayed to relevant users.

Announcements must be controlled and recorded appropriately.

---

# 8. AGRICULTURAL MARKETPLACE BUSINESS RULES

## 8.1 Product Listing

Every product listing must have a valid seller.

Products must have sufficient required information.

Products must follow approved marketplace policies.

## 8.2 Stock Management

Stock quantities must be validated before checkout creation and again under concurrency-safe database locking.

The system must prevent invalid stock operations.

Stock changes must be recorded where appropriate.

When a checkout is created, reserve its full required quantity for 30 minutes. Create reservations only after every item passes validation and as one atomic operation. Available stock is the product's recorded stock less active, unexpired reservations. An active reservation is not available to another checkout.

On verified payment success, confirm all reservations and decrement recorded stock once. On payment failure, payment/checkout expiration, or cancellation before payment, release reservations once. A late successful payment after release requires reconciliation and must not automatically decrement stock. Concurrent checkout attempts must serialize decisions for shared products and must never reserve more than the available quantity. Product stock remains stored on the product record for MVP; reservations do not imply a separate stock ledger.

## 8.3 Product Units

Agricultural products may use different measurement units.

Examples:

- Kilogram.
- Gram.
- Ton.
- Piece.
- Bundle.
- Sack.
- Box.

The approved MVP units are kilogram (`kg`), gram (`g`), ton (`ton`), piece/unit (`pcs`), bundle (`ikat`), sack (`karung`), and box (`dus`).

Unit conversion must not be performed automatically. Fractional quantities and minimum-purchase validation must be handled according to the selected unit without converting between units.

## 8.4 Product Listing Expiration

Each published product listing must have a maximum active period of 7 days from its publication or republishing time.

After expiration:

- The product listing must no longer appear as an active marketplace listing.
- The listing must not be permanently deleted.
- Historical information must be preserved.
- The seller must be notified where notification functionality exists.
- The seller may republish the listing if eligible.
- The seller must reconfirm product quality and availability before republishing.

Editing the following must not reset the 7-day active period:

- Product name.
- Product description.
- Price.
- Stock.
- Product images.

The listing expiration period must only reset through an explicitly approved republishing process.

The 7-day listing duration does not guarantee that agricultural products remain fresh for 7 days.

## 8.5 Product Availability

Products may become unavailable due to:

- Stock depletion.
- Listing expiration.
- Seller suspension.
- Product moderation.
- Seller cancellation of availability.
- Other approved operational conditions.

Product availability must be reflected in the marketplace.

## 8.6 Transaction Price

Every confirmed transaction must preserve its price snapshot.

The transaction must not depend on future product price changes.

Price calculations must be performed and validated on the backend.

For multi-seller checkout, preserve each seller order's item subtotal and confirmed shipping fee, plus the consolidated parent checkout total. Do not allow payment until every required seller has confirmed its shipping details.

## 8.7 Quantity-Based Pricing

Quantity-based pricing must be validated.

The applicable tier must be determined based on the approved quantity rules.

The price used during an order must be preserved.

## 8.8 Offer Pricing

Negotiated prices must be associated with the relevant offer and preserved in the mutually approved agreement snapshot. Agreement approval alone does not create an order, checkout, or payment; a subsequent negotiated checkout uses the shared checkout flow and snapshots the agreed price without changing the catalog price.

Negotiation history must be preserved.

## 8.9 Transaction Integrity

Orders must preserve:

- Parent checkout reference and the seller associated with each seller order.
- Product information snapshot.
- Seller information snapshot where applicable.
- Buyer information snapshot where applicable.
- Quantity.
- Unit.
- Price.
- Discounts where applicable.
- Shipping fees where applicable.
- Payment information.
- Order status history.

Transaction records must not be silently altered.

The parent checkout payment covers all seller-order subtotals and confirmed shipping fees. Payment state, seller-order state, and each seller order's fulfillment state must remain distinct.

---

# 9. ORDER AND RELATED LIFECYCLES

The parent checkout, payment, seller-order, fulfillment, and stock-reservation lifecycles are separate. A single status must not hide or replace their distinct states.

Both purchase paths converge on the same checkout and payment flow. The direct path starts with selected cart items. The negotiated path starts only after both parties approve an agreement and references its Purchase Request; it is limited to one seller and uses the agreement snapshot rather than cart rows. Before creating a negotiated checkout, validate the agreement and its validity, product and seller identity, agreed price/quantity/unit, product status, available stock, and applicable MOQ. Confirm shipping method, fee, and estimated timing before payment. Reject invalid or insufficient-stock checkouts in full with a clear reason and no partial orders or reservations.

The steps below describe the direct cart path; a negotiated checkout enters the same flow after mutual approval, uses the accepted offer snapshot instead of cart prices/quantities, and does not consume cart rows:

1. Buyer reviews selected cart items. Cart contents are not a price or stock guarantee.
2. PANEMU validates every item, current price, seller, and available stock. Any failure rejects the entire checkout with product-specific reasons and creates no order or reservation.
3. PANEMU creates a parent checkout and one seller order per seller with item/price snapshots, associates the selected cart rows with that checkout, and requests each seller's shipping confirmation. No stock is reserved yet; the checkout cannot be paid.
4. Each seller confirms the shipping method, final fee, and estimated timing within one hour. The buyer then sees each seller's subtotal and shipping fee and the complete checkout total.
5. After all confirmations, PANEMU revalidates every product, seller, price, MOQ, and stock level. If any seller misses the deadline or any final check fails, the checkout cannot proceed, seller orders do not enter fulfillment, active cart associations are released, and cart items remain.
6. PANEMU finalizes the parent total and atomically reserves all required stock for 30 minutes. The buyer starts one Midtrans Snap Sandbox payment for the complete parent checkout amount.
7. Midtrans status is established by verified server-to-server notification, never by browser callback. A verified success confirms reservations, decrements stock once, removes only the linked cart items for a cart-originated checkout, and enables each seller order to proceed independently. A negotiation-originated checkout releases any matching cart locks without deleting those cart rows.
8. Each seller processes and fulfills only their own seller order. Order and fulfillment state changes do not change the payment state.

### Parent Checkout State Set

The parent checkout state describes the consolidated checkout, not the status of an individual seller order or shipment:

- `awaiting_shipping_confirmation`: at least one seller has not confirmed the shipping details; payment is unavailable.
- `pending_payment`: all seller shipping details are confirmed, the checkout is finalized, stock is reserved, and payment may be initiated; the reservation deadline is 30 minutes from finalization.
- `paid`: a verified payment succeeded before reservations were released.
- `closed_unpaid`, `expired`, or `cancelled`: the unpaid checkout is terminal and all active reservations are released. The cart items remain. `closed_unpaid` is a parent-checkout outcome, not a payment status.
- `reconciliation_required`: a verified successful payment arrived after reservation release or another inconsistency prevents safe fulfillment. No stock is automatically consumed and seller orders remain on hold.

### Payment State Set

Each payment attempt has its own provider reference and provider-verified state:

- `pending`
- `successful`
- `failed`
- `expired`

An unverified or late provider notification must not be treated as an ordinary successful checkout. A late provider-confirmed success remains `successful` as a payment fact, while the parent checkout is `reconciliation_required`; seller orders remain on hold. A checkout must have at most one successful payment. A failed or expired payment releases the reservation and closes that checkout as `closed_unpaid` or `expired`; the buyer must create a new checkout to retry.

### Seller Order and Fulfillment State Sets

Each seller order has its own approved order lifecycle and its own fulfillment progress. Candidate order states remain created, processing, shipment/pickup preparation, shipped/ready for pickup, delivered/received, completed, cancelled, or rejected, subject to an approved transition policy. Payment states (`pending`, `failed`, `expired`, `successful`) are not seller-order states. Shipping and delivery states are not payment or order states. An unpaid or reconciliation-held seller order cannot enter fulfillment.

### Stock Reservation State Set

Each reservation is associated with one order item, its reserved quantity, and its expiration:

- `active`: reduces available stock until payment success, release, or expiration.
- `confirmed`: payment was verified before release; recorded stock is decremented exactly once.
- `released`: payment failed or the unpaid checkout was cancelled.
- `expired`: the 30-minute reservation deadline passed before verified payment.

Reservations are created only after all seller shipping confirmations and final checkout validation. Only active, unexpired reservations are subtracted from the product's recorded stock. Confirmed reservations are historical records and must not be counted a second time after the product stock decrement.

### Concurrency, Webhooks, and Provider Failures

- Lock affected product records in a consistent order and calculate stock after active reservations. Validate all products first; write the parent, seller orders, items, and all reservations in one database transaction. Any failure rolls the entire operation back. A competing checkout for the last available units must wait/revalidate and fail in full if insufficient stock remains.
- Apply payment events idempotently. Repeated notifications may be acknowledged but must not repeat stock or cart changes. Out-of-order notifications must not regress a terminal state.
- Verify webhook signature, expected provider reference, exact amount and currency, and the checkout/payment association before applying a state change. Preserve a minimal event history for audit.
- Keep provider network calls outside database transactions holding stock locks. If a Snap request times out with an unknown provider result, reconcile that reference before retrying; do not assume failure or initiate a duplicate charge.
- If verified success arrives after stock release, mark the parent for reconciliation, keep seller orders out of fulfillment, and do not consume stock automatically. The operational resolution is an open decision.
- Buyer cancellation before payment releases reservations. Post-payment cancellation and refund behavior remain subject to the open cancellation/refund policy.

### Open Business Decisions Before Production Payments

- Define settlement and payout arrangements and schedule for each seller; Midtrans Snap must not be assumed to split one checkout payment among sellers.
- Define each seller's receiving account or payout method and the basis/timing for recognizing and releasing that seller's entitlement.
- Approve order cancellation, return-of-funds, and refund rules, including who authorizes a refund and how it relates to already-paid seller orders.
- Define the operational resolution for a verified late payment after reservations have been released, including who reviews it and how the buyer is made whole. No automatic stock decrement or fulfillment is permitted.
- Approve any platform service fee, buyer fee, or provider transaction fee and its presentation. Until approved and verified, do not invent, charge, or display an amount.
- Define operational reconciliation when provider settlement/fund records differ from PANEMU's internal payment and seller-entitlement records.

The final state machine must define:

- Valid transitions.
- Transition actors.
- Transition conditions.
- Parent-checkout and seller-order consequences.
- How verified payment gates seller-order fulfillment.
- Reservation acquisition, confirmation, release, and expiration effects.
- Fulfillment effects.
- Notification effects.
- Audit requirements.

---

# 10. PRODUCT LIFECYCLE

## 10.1 Product States

The MVP stores the following product statuses:

- Draft.
- Pending review.
- Published.
- Rejected.
- Suspended.
- Archived.

New products must be approved by an administrator before they become visible in the marketplace. Expiration is derived from the listing's expiration date, and out-of-stock availability is derived from stock and minimum purchase quantity rather than stored as separate statuses.

## 10.2 Product Publication

Products must be validated before publication.

Required product information must be present.

Products must remain pending review until an authorized administrator approves them. The publication date must be recorded when they are approved.

The expiration date must be calculated based on the approved 7-day rule.

## 10.3 Product Expiration

Expired products must not be treated as active marketplace listings.

Expired products must preserve historical information.

## 10.4 Republishing

Republishing must require the seller to reconfirm:

- Product availability.
- Stock.
- Product quality.
- Applicable product information.

Republishing must establish a new approved listing active period.

---

# 11. UI/UX AND DESIGN REQUIREMENTS

## 11.1 Design Direction

PANEMU must have a modern, professional, clean, and responsive marketplace interface.

The design must prioritize:

- Usability.
- Readability.
- Product discovery.
- Agricultural information.
- Transaction clarity.
- Consistency.
- Accessibility.
- Responsive behavior.

## 11.2 Design Identity

The primary visual identity is based on green and white.

The design may use:

- Green as primary brand color.
- White and light gray as surfaces.
- Dark green or navy for supporting sections.
- Neutral text.
- Agricultural imagery.
- Consistent iconography.
- Modern typography.

The approved PANEMU Design System must be the reference for implementation.

The approved primary PANEMU green is `#00773B`. The design system and implementation must use this value consistently.

## 11.3 UI/UX Reference

The existing Google Stitch designs are reference materials for PANEMU UI/UX.
The Project Owner-provided `panemu_admin_dashboard (1).html` and its accompanying screenshot are visual references for the Admin Dashboard. They do not approve the sample values, sample identities, fake activity entries, placeholder navigation targets, toast-only actions, chart data, or every module shown in the HTML.

The designs must be audited before implementation.

The design reference must not be treated as an unquestionable source of business logic.

If a design conflicts with this PRD:

1. The conflict must be identified.
2. The Project Owner must be informed.
3. The business rule must be clarified.
4. The design must be updated if necessary.
5. Implementation must follow the approved decision.

For the Admin Dashboard reference:

- Preserve the approved overall visual hierarchy, administrative layout, responsive card/grid composition, and visual direction unless the Project Owner approves a change.
- Replace every sample number, sample person, and sample activity with live data before presenting it as operational.
- A component that has no source data or backend operation must show an honest unavailable state or remain non-interactive; it must not imply success.
- A chart requires a documented data source, formula, period, and time zone. If those are missing, do not draw a sample chart as live analytics.
- Admin navigation must lead to a real authorized route or clearly show that the module is not yet available. `href="#"`, fake buttons, and toast-only actions are not functional implementations.

## 11.4 Responsive Design

PANEMU must support:

- Desktop.
- Tablet.
- Mobile.

Responsive design must not merely shrink desktop layouts.

Navigation, forms, product cards, dashboards, tables, and transaction interfaces must adapt appropriately.

## 11.5 Reusable Components

PANEMU must use reusable Laravel Blade components where appropriate.

Potential components:

- Navbar.
- Footer.
- Buttons.
- Product cards.
- Form inputs.
- Badges.
- Modals.
- Alerts.
- Search bar.
- Breadcrumbs.
- Pagination.
- Tables.
- Sidebar navigation.
- Dashboard widgets.
- Product image galleries.
- Order status indicators.

Reusable components must be created based on actual design and implementation needs.

## 11.6 UI/UX Implementation

The Stitch HTML output must not be copied wholesale into production Laravel views.

The implementation must:

- Reuse layouts.
- Use Blade components.
- Use Laravel routes.
- Use Laravel data structures.
- Use backend validation.
- Use reusable styles.
- Use the project's existing Tailwind/Vite setup.

Production must not rely on Tailwind CDN.

## 11.7 UI/UX Audit

Before implementation, the following must be reviewed:

- Page inventory.
- Navigation structure.
- User flows.
- Duplicate pages.
- Responsive layouts.
- Design consistency.
- Form behavior.
- Business rule consistency.
- Missing states.
- Error states.
- Loading states.
- Empty states.
- Confirmation states.
- Accessibility.

---

# 12. TECHNICAL ARCHITECTURE

## 12.1 Platform

PANEMU is a responsive web application.

## 12.2 Technology Stack

### Backend

- Laravel.
- PHP.

### Frontend

- Blade.
- Tailwind CSS.
- JavaScript.

### Database

- MySQL.

### Development Environment

- Visual Studio Code.
- XAMPP.
- Git.
- GitHub.
- GitHub Copilot.

### Build Tools

- Node.js.
- npm.
- Vite.

## 12.3 Architecture Principles

PANEMU must follow maintainable Laravel architecture.

The application must:

- Use Laravel conventions.
- Separate business logic from presentation.
- Use reusable components.
- Use database transactions when necessary.
- Validate input.
- Use authorization.
- Avoid unnecessary duplication.
- Maintain clear responsibilities.
- Preserve existing working functionality.

## 12.4 Backend Structure

The implementation may use:

- Controllers.
- Models.
- Services where appropriate.
- Form Requests.
- Policies.
- Middleware.
- Jobs.
- Events.
- Notifications.
- Database migrations.
- Seeders.
- Tests.

The architecture must not be unnecessarily complicated.

## 12.5 Frontend Structure

The frontend must use:

- Blade layouts.
- Blade components.
- Tailwind CSS.
- JavaScript where necessary.

Frontend logic must not replace backend validation.

## 12.6 Database

PANEMU uses MySQL.

Database structure must follow approved requirements.

Migrations must preserve database integrity.

Existing data must not be destroyed without explicit approval.

---

# 13. DATABASE AND DATA INTEGRITY

## 13.1 Database Principles

The database must:

- Preserve data integrity.
- Support multiple user roles.
- Preserve transaction history.
- Support product expiration.
- Support order history.
- Support financial records.
- Support authorization.
- Avoid unnecessary duplication.
- Use appropriate constraints.
- Support scalable development.

## 13.2 Candidate Database Entities

The following entities are potential database structures.

They are not automatic instructions to create all tables.
Names in this candidate list do not prove that a table, model, route, or workflow exists in the current workspace. The inspected workspace inventory below is the source for current dashboard-data availability.

### Confirmed Dashboard-Relevant Workspace Data (11 December 2026)

The following tables/fields were found in current migrations and models:

- `users`: account identity and timestamps; verification timestamps are added by later migrations.
- `roles`, `user_roles`: role names/slugs and user-role assignments.
- `farmer_profiles`, `reseller_profiles`: seller profile data, `review_status`, `reviewed_at`, `reviewed_by`, `review_note`, and timestamps.
- `products`, `categories`: product status, publication/expiration timestamps, stock/minimum quantity, price, category active state, and timestamps.
- `product_listing_histories`: listing publication/expiration history; not sales or stock-movement history.
- `purchase_requests`, `purchase_request_items`, `purchase_request_status_history`: buyer-seller requests and request status changes; not confirmed orders, payments, or fulfillment.
- `notifications`: generic user notifications; no Admin event contract was identified.

No current migration/model for `checkout_transactions`, confirmed `orders`, `order_items`, `order_status_histories`, `payments`, `payment_transactions`, `stock_reservations`, `shipments`, `refunds`, `disputes`, `admin_activity_logs`, or `admin_permissions` was found during this audit. These names remain candidate concepts only and must not be used as if their implementation already exists.

### User and Authentication

- users.
- roles.
- user_roles.
- otp_verifications.
- user_profiles.

### Seller

- farmer_profiles.
- seller_stores.
- seller_verifications.

### Buyer

- buyer_profiles.
- addresses.

### Marketplace

- categories.
- products.
- product_images.
- product_listing_history.

The approved initial MVP schema includes categories, products, product_images, and product_listing_histories. Each product must reference exactly one seller profile: a farmer profile or a reseller profile. Product stock is stored on the product record for MVP; a separate stock ledger is not included in this initial schema.

### Pricing

- product_price_tiers.
- product_price_history.

### Transactions

- carts.
- cart_items.
- checkout_transactions.
- orders.
- order_items.
- order_status_histories.
- stock_reservations.

`checkout_transactions` is the parent for one buyer checkout and stores the buyer, reference, consolidated total snapshot, currency, status, and payment deadline. `orders` are seller orders: one row per seller in that parent transaction, with that seller's identity, subtotal, confirmed shipping fee, total, and required delivery/pickup snapshot. `order_items` belong to one seller order and preserve product name, unit, quantity, unit price, and line total at checkout. `order_status_histories` record seller-order status transitions with actor, timestamp, from/to status, and note; they must not be used for payment events.

`stock_reservations` records the reserved quantity for an order item, its state, and `expires_at`. Active, unexpired reservations reduce available product stock. The initial reservation lifetime is 30 minutes from final checkout confirmation, after all seller shipping details are confirmed. Existing product stock remains on the product record; do not create a duplicate stock table or ledger solely for reservations.

While a checkout is active, each selected cart item must be associated with that checkout so it cannot be submitted into another active checkout and the exact cart rows can be removed after verified payment success. Release that association without deleting the cart rows when an unpaid checkout fails, expires, or is cancelled. Order-item snapshots must remain intact after source cart rows are removed.

An offer-originated checkout may reference its Purchase Request and approved agreement but does not convert or replace that request. The agreement snapshot preserves the product, seller, price, quantity, and unit. Only one active checkout may reference an agreement; repeated attempts reuse the active checkout reference and cannot create duplicate orders or reservations. Negotiated checkout items are not sourced from the cart. Prevent simultaneous active checkouts for the same buyer, seller, product, and unit across both paths; matching cart rows remain for review and must be explicitly confirmed as a separate purchase after the active checkout ends. In the current workspace, negotiated checkouts reference the accepted conversation offer; `purchase_request_id` is optional and is not populated because no reliable relationship from the offer/conversation to a Purchase Request has been established.

### Offers

- offers.
- offer_histories.

### Payment

- payments.
- payment_transactions.

`payments` records Midtrans Snap attempts linked to the parent checkout, including provider reference, amount/currency, provider status, and expiration. A checkout must not have more than one successful payment. `payment_transactions` is the append-only/minimally retained event history for provider notifications and state changes; it supports idempotent processing and audit and is not a second payment-attempt table. Store a provider event/reference or stable event fingerprint with a uniqueness rule sufficient to prevent reapplying the same event. Do not store unnecessary sensitive provider payload data.

The consolidated payment is received through PANEMU's merchant account. It is not automatically platform revenue. The candidate `seller_earnings` record represents each seller's entitlement separately, linked to a seller order and its transaction outcome; it is not a payout or a seller balance available for withdrawal. The amount calculation and conditions for recognizing/releasing that entitlement remain open. No automatic transfer to sellers is approved.

Conceptual relationships:

```text
carts / cart_items
    └── checkout_transactions (one buyer checkout)
          ├── orders (one seller order per seller)
          │     ├── order_items
          │     │     └── stock_reservations (one reservation per item)
          │     ├── order_status_histories
          │     └── seller_earnings (seller entitlement, not payout)
          └── payments (one or more attempts; at most one success)
                └── payment_transactions (provider event history)

purchase_requests / purchase_request_items
    └── approved agreement snapshot
          └── checkout_transactions (optional Purchase Request reference; one active checkout per agreement)
```

Cart rows linked to a direct checkout remain until verified payment success, then only the rows associated with that checkout are removed. A failed, expired, or cancelled unpaid checkout leaves those cart rows intact. A negotiated checkout does not consume cart rows and does not change Purchase Request status to an order or payment status. Negotiation/agreement, checkout, payment, and seller-order statuses remain separate. Core checkout, order, reservation, and payment entities are implemented through workspace migrations; seller earnings, settlement, payout, shipment tracking, and refunds remain deferred or conceptual. Do not alter or repurpose `purchase_requests`, `purchase_request_items`, or `purchase_request_status_history`.

### Shipping

- shipments.
- shipment_tracking_events.

### Communication

- conversations.
- conversation_participants.
- messages.

### Reviews

- reviews.

### Notifications

- notifications.

### Financial Management

- seller_earnings.
- payout_requests.
- payout_transactions.

### Refunds and Disputes

- refunds.
- disputes.
- dispute_evidence.

### Administration

- admin_permissions.
- admin_activity_logs.
- moderation_records.

### Market Price Data

- market_price_records.
- market_price_sources.

The final database structure must be determined based on approved functional requirements and relationship design.

## 13.3 Database Change Rules

Before modifying the database, the AI agent must:

1. Inspect the existing database structure.
2. Inspect existing migrations.
3. Inspect existing models.
4. Identify dependencies.
5. Explain the proposed change.
6. Avoid destructive changes.
7. Obtain approval for high-risk changes.
8. Create appropriate migration files.
9. Validate the migration.
10. Verify the result.

## 13.4 Transaction Data

Transaction data must preserve historical information.

The system must not rely on live product records alone to reconstruct historical orders.

Store item name/unit/quantity/price, seller identity, each seller's confirmed shipping method/fee/timing, consolidated total, currency, buyer and delivery details needed for fulfillment, provider reference, and relevant status/event history as transaction-time snapshots. The parent total must equal the sum of seller-order totals; each seller-order total must equal its item subtotal plus its confirmed shipping fee and any explicitly approved adjustments. The same item or seller must not be duplicated across a second active checkout.

The relationship is one checkout transaction to many seller orders and payment attempts; one seller order to one seller and many order items; one order item to its reservation record; one parent checkout to payment attempts; one payment attempt to provider event history; and one seller order to its status history.

---

# 14. SECURITY AND PRIVACY

## 14.1 Authentication

PANEMU must use secure authentication mechanisms.

Authentication must be validated on the backend.

## 14.2 Authorization

Authorization must be enforced on the backend.

Role and permission checks must not rely exclusively on frontend controls.

The buyer may access the complete parent checkout and its seller orders. Each seller may access only the seller order, items, shipping details, and fulfillment records assigned to that seller. Payment provider credentials, payment event processing, and reconciliation are server-side operations.

## 14.3 OTP Security

OTP functionality must include:

- Expiration.
- Attempt limits.
- Rate limiting.
- Single-use validation.
- Secure storage.
- Secure delivery.
- Verified contact requirements.

## 14.4 Password Security

Passwords must be handled using Laravel's secure password hashing mechanisms.

## 14.5 Input Validation

All relevant user input must be validated.

## 14.6 File Uploads

File uploads must be validated.

The system must restrict:

- File types.
- File sizes.
- Unauthorized access.
- Dangerous files.

Sensitive files must use secure storage.

## 14.7 Seller Verification Documents

Seller verification documents must:

- Be stored securely.
- Be accessible only to authorized personnel.
- Not be publicly exposed.
- Follow approved retention policies.
- Be protected against unauthorized downloads.

## 14.8 Payment Security

Payment processes must:

- Use Midtrans Snap Sandbox for the initial integration and approved provider mechanisms.
- Verify server-to-server notification signatures, provider transaction references, exact amount and currency, and the associated checkout before changing payment state.
- Process repeated and out-of-order notifications idempotently; prevent more than one successful payment per checkout.
- Treat browser redirects/callbacks as informational only, never as proof of payment.
- Keep Server Key and other provider secrets on the server and out of frontend code.
- Reconcile uncertain provider outcomes and late successes without automatically consuming released stock.
- Prevent unauthorized payment status changes.
- Preserve payment history.
- Avoid exposing sensitive payment information.

## 14.9 Audit Logging

Relevant administrative actions must be recorded.

Audit logs must not be arbitrarily deleted.

---

# 15. EXTERNAL SERVICES AND INTEGRATIONS

Potential integrations include:

| Service                       | Purpose                   | Status                                       |
| ----------------------------- | ------------------------- | -------------------------------------------- |
| Midtrans Snap                 | Payment gateway           | Selected for initial Sandbox integration; production use is conditional on verified fund flow and approved financial policies |
| Meta WhatsApp Cloud API       | OTP and notifications     | Selected; credentials and approved OTP template required |
| Email service                 | OTP and notifications     | Pending implementation                       |
| Google Maps or OpenStreetMap  | Geographic discovery      | Pending decision                             |
| Logistics provider            | Shipping and tracking     | Pending decision                             |
| Gemini API                    | Buyer product recommendations | Implemented; requires `GEMINI_API_KEY`; agricultural advice remains future scope |
| External market data provider | Market price information  | Pending decision                             |

## 15.1 Integration Rules

External integrations must:

- Be approved before implementation.
- Have documented credentials.
- Use secure backend handling.
- Have error handling.
- Have timeout handling where applicable.
- Have logging where appropriate.
- Avoid exposing API keys in frontend code.
- Avoid pretending to function when not connected.

## 15.2 API Keys

API keys must not be exposed in:

- Public frontend code.
- Public GitHub repositories.
- Client-side JavaScript where secrets are involved.
- Publicly accessible configuration files.

Secrets must be stored using approved environment configuration.

---

# 16. AI FEATURES AND AI SAFETY

## 16.1 AI Nearby Buyer Matching

PANEMU intends to support nearby buyer matching.

The initial implementation must use transparent rule-based scoring unless a validated machine learning model is approved.

The feature must not falsely claim to use machine learning.

### Proposed Scoring

| Criteria                      | Weight |
| ----------------------------- | -----: |
| Product compatibility         |    30% |
| Distance                      |    25% |
| Price compatibility           |    20% |
| Quantity compatibility        |    15% |
| Product quality compatibility |    10% |
| Total                         |   100% |

These weights are the proposed initial design.

They may be adjusted only through approved changes.

### Matching Requirements

The system may evaluate:

- Product compatibility.
- Distance.
- Price.
- Quantity.
- Product quality.
- Buyer requirements.

The system must explain why a match is recommended where possible.

Matching must not fabricate buyer information.

## 16.2 AI Agricultural Assistant

PANEMU intends to provide an AI agricultural assistant.

The assistant may help users with:

- Agricultural information.
- Product cultivation information.
- General agricultural questions.
- Agricultural market knowledge.
- Basic operational assistance.

The assistant must not be presented as a replacement for professional agricultural consultation when expert intervention is necessary.

## 16.3 AI Integration

Gemini API is a candidate provider for the AI Agricultural Assistant.

The approved buyer product-recommendation assistant uses the Gemini API through the backend. The application selects active public catalog candidates and ranks them using product relevance and the buyer's saved city/province match; Gemini may explain those candidates but must not invent products or change their order. The feature does not calculate kilometer distance or verify product quality or freshness.

AI integration must:

- Operate through the backend.
- Protect API credentials.
- Validate requests.
- Apply rate limits.
- Manage costs.
- Prevent unauthorized database access.
- Avoid exposing sensitive user information.
- Provide appropriate error handling.

## 16.4 AI Development Restrictions

AI functionality must not:

- Automatically modify financial records.
- Automatically approve refunds.
- Automatically modify user permissions.
- Automatically alter transaction history.
- Access unrestricted database information.
- Perform unauthorized actions.

---

# 17. NON-FUNCTIONAL REQUIREMENTS

## 17.1 Performance

PANEMU should provide responsive user interactions.

Performance optimization must consider:

- Database queries.
- Product images.
- Pagination.
- Search.
- Caching.
- Application loading.
- Frontend assets.

Performance targets must be defined and measured during implementation.

## 17.2 Reliability

PANEMU must handle:

- Validation failures.
- Database errors.
- Payment failures.
- External service failures.
- Stock changes.
- Unauthorized access.
- Missing data.

## 17.3 Scalability

PANEMU architecture should allow future expansion.

Scalability must not result in unnecessary complexity during MVP implementation.

## 17.4 Maintainability

Code must be:

- Readable.
- Maintainable.
- Consistent.
- Reusable where appropriate.
- Documented where necessary.

## 17.5 Accessibility

PANEMU should support:

- Readable text.
- Appropriate contrast.
- Keyboard navigation.
- Accessible forms.
- Clear error messages.
- Semantic interfaces where practical.

## 17.6 Responsive Design

PANEMU must function across supported screen sizes.

## 17.7 Localization

The primary interface language is Bahasa Indonesia.

The application must use clear and consistent terminology.

---

# 18. MVP SCOPE

## 18.1 MVP Objective

The MVP must establish a functional agricultural marketplace with the essential product discovery, seller management, purchasing, and transaction workflows.

The MVP must prioritize reliable core functionality rather than the number of implemented features.

## 18.2 MVP Features

### Foundation

- Laravel application.
- Database.
- User authentication.
- User roles.
- Authorization.
- User profiles.

### Seller

- Seller onboarding.
- Store profile.
- Product creation.
- Product editing.
- Product images.
- Stock management.
- Product listing.
- Product expiration.

### Marketplace

- Homepage.
- Product categories.
- Product discovery.
- Search.
- Filtering.
- Product detail.
- Seller information.

### Buyer

- Buyer profile.
- Address management.
- Shopping cart.
- Checkout.
- Order history.
- Order detail.

### Dashboard and Access

- One separate Admin Dashboard for the controlled Admin role.
- One shared User Dashboard for Buyer and Seller accounts; no separate Buyer Dashboard or Seller Dashboard.
- Seller features remain visible in the shared navigation and are locked until the corresponding application is approved.
- Admin is not an eligible Buyer or Seller account role.
- Backend authorization must enforce all role, approval, ownership, and permission requirements.

### Transactions

- Order creation.
- Order status management.
- Multi-seller parent checkout and seller-order creation.
- Midtrans Snap Sandbox payment integration.
- Shipping management, subject to approved workflow.
- Order tracking, subject to approved workflow.

### Admin

- Admin dashboard.
- User management.
- Seller verification.
- Product moderation.
- Order monitoring.

These are approved MVP targets, not claims that the current backend already supports them. Current availability and dependencies are defined in Section 7.29. Payment monitoring, refunds, disputes, settlement, payouts, advanced analytics, and general platform settings are not automatically included in the MVP.

### Quality

- Backend validation.
- Authorization.
- Database integrity.
- Testing.
- Error handling.
- Responsive UI.

## 18.3 MVP Prioritization

The MVP must not automatically include every designed page or feature.

Features must be implemented based on dependencies and approved scope.

### Owner-Approved MVP Decisions (30 November 2026)

- The original single-seller checkout scope is superseded by the owner-approved multi-seller checkout update dated 16 December 2026 below.
- Product prices are fixed per unit; sellers may set a minimum purchase quantity. Tier pricing and negotiation are deferred.
- New products require administrator approval before publication.
- Shipping is coordinated manually through seller-managed delivery or buyer pickup; the seller confirms the final fee and estimated timing before payment.
- Production payments are enabled only after the provider and complete fund-receipt, settlement, and refund flows are verified. The initial Midtrans Snap Sandbox integration is specified in the 16 December 2026 update below. PANEMU does not claim escrow, platform commission, buyer service fees, internal balances, or automated payouts.
- Refund and dispute management is deferred to Phase 2.
- Operational screens use real application data. Prototype/seed examples must be labeled, and missing data must use empty states.
- The approved primary brand color is `#00773B`.

### Owner-Approved Scope Update (3 December 2026)

- Account holders may update their profile. A changed email or WhatsApp number remains pending until OTP verification succeeds.
- Farmer and reseller applications require administrator review; seller permissions are granted only after approval.
- Product-related chat is non-real-time. Buyer and seller offers include price and quantity, expire after 24 hours, and retain counteroffer history.
- Accepting an offer records an agreement only; it does not change the catalog price or itself create an order or checkout. The 17 December 2026 update below permits a separate checkout from a mutually approved agreement.
- The buyer-facing product recommendation assistant uses Gemini through the backend and ranks real active products by product relevance and saved city/province match; it does not claim exact travel distance, product freshness, or verified quality.
- These approved workflows and the scoped buyer product-recommendation assistant supersede their earlier MVP/Phase 3 deferrals below. AI nearby-buyer matching and general agricultural advice remain deferred.

### Owner-Approved Scope Update (5 December 2026)

- A new non-admin user signing in with Google must choose one initial role before entering the shared User Dashboard.
- Google users whose account already has an active role must not be shown initial role selection again, and Google sign-in must preserve all existing roles.
- Buyer role selection activates Buyer access. Farmer and Reseller selections begin the existing seller-application flow; seller roles and selling permissions remain inactive until administrator approval.
- Users may add roles later without removing existing roles. Buyer may be added from the profile; Farmer and Reseller continue to require seller applications and administrator approval.
- Shopping cart and buyer product recommendations remain available to Buyer and active Reseller accounts. Farmer accounts can gain those features by adding the Buyer role.
- Admin is assigned through a controlled process and is not offered in public registration or Google role selection. Admin accounts go to the separate Admin Dashboard.
- AI seller copywriting and pricing recommendations are deferred and are not part of this scope.

### Owner-Approved Scope Update (8 December 2026)

- The marketplace header keeps the PANEMU brand, search, dynamic commodity categories, signed-in status, and the user's account roles.
- Visitors who are not signed in see Masuk and Daftar links in the upper-left marketplace header; signed-in users do not see these guest links.
- The primary marketplace shortcuts are Asisten AI, Notifikasi, Keranjang, and Tools. Tools navigates directly without opening a submenu and must not expose Admin-only screens. Non-admin users reach the shared User Dashboard; the dashboard then applies their permissions.
- The existing seller application page may remain a Seller application/overview section inside the shared User Dashboard; it is not a separate Seller Dashboard. It may show real product counts, listing statuses, and current available stock; it must not show fabricated sales or revenue metrics.
- Sales totals and sales-trend charts must remain unavailable until the order/transaction workflow and historical transaction records are implemented. The current stock snapshot and product publication history are not substitutes for sales or stock-movement history.
- Orders, wishlist, earnings, payouts, and account settings pages must not be shown as links until implemented.
- Account role management remains on the profile page. The header must not imply that one role is active or replace roles when users add another role.
- Marketplace navigation must not expose administrator-only screens. Category navigation must remain available without requiring horizontal scrolling on mobile.

### Owner-Approved Dashboard Navigation Update

- Existing authenticated marketplace pages share one role-aware dashboard header and sidebar; the menu marks the current destination and uses the existing marketplace search, account-role summary, and four primary shortcuts.
- The shared User Dashboard covers existing buyer assistant, seller product/application pages, chat, profile/contact verification, cart, and notifications. Seller features remain visible to Buyers but locked until approval; Admin pages use a separate administrative layout.
- Available destinations require implemented routes and backend permissions. Locked Seller destinations must explain the application/approval requirement and must not perform seller operations. Settings and role management continue to link to their existing profile sections. Unimplemented Buyer features remain unavailable rather than being presented as working links.
- Buyers can begin a seller application through the existing role-management flow. A pending application does not grant a Seller role or unlock Seller operations.
- The header displays the user's account roles, not a singular active role. The shared dashboard does not introduce a role-switching or role-replacement flow.

### Owner-Approved Scope Update (11 December 2026)

- PANEMU has exactly two primary dashboard experiences: the separate Admin Dashboard and the shared User Dashboard for Buyer and Seller accounts.
- Buyer and Seller use the same User Dashboard layout, header, sidebar, and navigation. Do not create distinct Buyer and Seller dashboards.
- Seller feature groups remain visible to Buyer accounts in a locked state. Selling access requires an approved Farmer/Reseller application, the corresponding Seller role, and backend authorization.
- Farmer and Reseller applications both require Admin review. Application review status and role ownership remain separate; pending/rejected applications do not grant Seller permissions.
- Admin accounts are dedicated to platform administration and must not be treated as Buyer/Farmer/Reseller accounts. After successful authentication, Admin goes to the Admin Dashboard; non-admin Buyer, Seller, and seller-applicant accounts go to the marketplace homepage and can open the shared User Dashboard through Tools.
- The Admin Dashboard HTML is a visual reference only. Operational data must be real and source-mapped; sample values, charts, names, and activity entries are not approved data or behavior.
- The Admin Dashboard modules and release status are defined in Section 7.29. Seller-application review, product moderation, and the core checkout/order/payment backend are available in the workspace; Admin order/payment monitoring remains outside the approved Dashboard scope.
- Orders, payments, fulfillment, refunds, settlement, and payouts have separate records and lifecycles. Purchase requests are not orders or payments.
- Metrics, charts, activity feeds, notification counts, and controls must follow the data-source and empty/unavailable/error-state rules in Section 7.29. No placeholder value may be represented as operational.

### Owner-Approved Transaction Scope Update (16 December 2026)

- One checkout may contain products from multiple sellers. PANEMU creates one parent checkout transaction and one seller order per seller. Each seller order has its own item/price snapshot, subtotal, confirmed shipping details and fee, total, status history, and independent fulfillment lifecycle.
- The buyer makes one consolidated payment through Midtrans Snap. The initial integration is Sandbox only. A single checkout may have no more than one successful payment; provider payment state is distinct from seller-order and fulfillment state.
- Purchase Requests remain a separate request/negotiation workflow. They do not automatically become orders and do not represent payment.
- Before payment, every seller represented in the checkout must confirm the shipping method, final fee, and estimated timing. The buyer must see the consolidated total; an unconfirmed fee cannot be treated as zero or replaced with a sample amount. The 17 December 2026 update below sets the seller response deadline to one hour.
- After shipping confirmations and successful final all-item validation, reserve all required stock atomically for 30 minutes. Active, unexpired reservations reduce available stock. Verified payment success confirms reservations and decreases recorded stock exactly once; failure, expiration, or unpaid cancellation releases reservations.
- A late successful payment received after reservation release requires reconciliation. It must not automatically reduce stock or release seller orders for fulfillment.
- Cart items remain until verified payment success. Prevent items in an active checkout from being checked out again. Remove only the items linked to that checkout after success; failed, expired, or cancelled unpaid checkouts leave cart items available for a new checkout.
- All-or-nothing validation covers publication/moderation status, listing active period, reserved availability, MOQ, current price, seller identity/eligibility, and purchase terms. Any failure rejects the complete checkout with product-specific reasons and creates no partial orders or reservations.
- The core checkout schema described in Section 13.2 is implemented through migrations in the workspace. This does not imply that those migrations have been run against the active database. `purchase_requests` and its item/status-history tables remain separate and unchanged.
- All buyer payments for a multi-seller checkout are received through PANEMU's merchant account. The consolidated payment is transaction money to be accounted for, not automatically PANEMU revenue. Each seller's entitlement is recorded separately by seller order and transaction outcome; this does not mean settlement or payout has occurred.
- Midtrans Snap must not be assumed to split payments among sellers. Settlement and payout mechanics/schedule, seller receiving account or method, refund/cancellation/return-of-funds policy, late-payment operational resolution, platform/provider fees, and reconciliation when provider funds differ from internal records remain open decisions. No automatic payout or transfer is approved.

### Owner-Approved Negotiated Checkout and Shipping Deadline Update (17 December 2026)

- PANEMU supports two entry paths to the same checkout, order-management, stock-reservation, and Midtrans Snap payment flow: direct purchase from the cart, and purchase from a mutually approved negotiation agreement.
- A “Continue to Payment” action is available only after both buyer and seller approve the agreement. The agreement preserves the agreed product, seller, price, quantity, and unit. Approval alone is not an order, checkout, or successful payment.
- A Purchase Request remains a request/negotiation record and is never converted into an order. A negotiated checkout may reference its Purchase Request and agreement; checkout creates the parent transaction and seller order using the existing transaction architecture. Negotiation, checkout, payment, and seller-order states remain distinct.
- Negotiated checkout initially supports one seller. It uses the shared checkout validation, transaction snapshots, atomic 30-minute stock reservations, shipping confirmation before payment, and Midtrans Snap Sandbox flow. The cart remains a multi-seller checkout path.
- Each seller has one hour from the shipping-confirmation request to confirm shipping method, final fee, and estimated timing. Do not reserve stock while waiting. After every confirmation, revalidate and finalize checkout; the 30-minute stock reservation and payment deadline start at finalization.
- Before negotiated checkout, validate agreement validity and snapshot integrity; product status, agreed price, available stock, applicable MOQ, and seller identity; reject the whole checkout with a clear reason if any check fails. Do not create partial orders or reservations.
- An agreement can have only one active checkout. Repeated requests must reuse/reference that checkout and cannot create duplicate checkouts, orders, or reservations. Prevent an active checkout for the same buyer, seller, product, and unit through the other purchase path. If the agreed product is already in the buyer's cart, reject negotiated checkout and leave the cart unchanged; the buyer must remove that item before retrying. While a negotiated checkout is active, adding that product to the buyer's cart is also rejected. Once the checkout ends without payment, the buyer may use either path again.
- Checkout requires a non-empty address in the buyer's User Profile and snapshots that address for seller shipping confirmation. If the profile has no address, the buyer must add one before starting checkout.
- A pending offer expires 24 hours after submission. Once the other party accepts, the agreement remains valid for 24 hours from that approval (`responded_at`). Expired agreements cannot start or finalize checkout.

---

# 19. DEFERRED FEATURES

The following features may be implemented after the core marketplace is validated.

## Phase 2 Candidates

- Quantity-based pricing.
- Reviews.
- Advanced seller analytics.
- Wishlist.
- Advanced notifications.
- Refund and dispute management.
- Seller financial management.
- Payout management.
- Advanced administrative operations.
- Advanced analytics and reporting within the existing shared User Dashboard or Admin Dashboard; this does not authorize separate Buyer/Seller dashboards.

The exact phase assignment may change after the transaction model is finalized.

## Phase 3 Candidates

- AI Nearby Buyer Matching.
- AI Agricultural Assistant.
- External market price data.
- Advanced market price comparison.
- Advanced logistics integration.
- Advanced analytics.
- Real-time chat.
- Advanced marketplace recommendation systems.

These features must not be implemented prematurely.

---

# 20. DEVELOPMENT ROADMAP

## Phase 1 — Project Foundation

Objectives:

- Inspect the existing Laravel project.
- Confirm the architecture.
- Review existing database.
- Establish reusable layouts.
- Establish UI component structure.
- Confirm authentication.
- Confirm authorization.
- Prepare testing infrastructure.

## Phase 2 — Authentication and User Management

Objectives:

- Registration.
- Login.
- OTP.
- Verification.
- User profiles.
- Role management.
- Authorization.

## Phase 3 — Seller Foundation

Objectives:

- Seller onboarding.
- Store profile.
- Product management.
- Product images.
- Product stock.
- Product expiration.

## Phase 4 — Marketplace Core

Objectives:

- Homepage.
- Product discovery.
- Categories.
- Search.
- Filtering.
- Product detail.
- Seller profiles.

## Phase 5 — Buyer Purchasing

Objectives:

- Shared User Dashboard purchasing sections.
- Address management.
- Shopping cart.
- Checkout.
- Order creation.
- Order detail.

## Phase 6 — Transactions and Fulfillment

Objectives:

- Order lifecycle.
- Payment integration.
- Shipping.
- Order tracking.
- Transaction validation.

## Phase 7 — Wholesale and Negotiation

Objectives:

- Quantity-based pricing.
- Offer system.
- Negotiation history.
- Wholesale purchasing.

## Phase 8 — Marketplace Operations

Objectives:

- Admin dashboard.
- User management.
- Seller verification.
- Product moderation.
- Order management.
- Refunds.
- Disputes.
- Financial operations.

## Phase 9 — Advanced Features

Objectives:

- AI matching.
- AI assistant.
- Market price information.
- Advanced analytics.
- External integrations.

## Phase 10 — Testing and Deployment

Objectives:

- Functional testing.
- Integration testing.
- Security testing.
- UI/UX testing.
- Performance testing.
- Deployment.
- Monitoring.

The roadmap is dependency-oriented and may be adjusted with approval.

---

# 21. TESTING REQUIREMENTS

PANEMU must implement appropriate testing.

## 21.1 Unit Testing

Test important business logic.

Examples:

- Price calculation.
- Tier pricing.
- Stock validation.
- OTP validation.
- Listing expiration.
- Order status transitions.

## 21.2 Feature Testing

Test:

- Authentication.
- Authorization.
- Product management.
- Search.
- Cart.
- Checkout.
- Order management.
- Payment handling.
- Shipping.
- Admin operations.

## 21.3 Integration Testing

Test relevant integrations.

Examples:

- Payment gateway.
- OTP provider.
- Email delivery.
- Shipping provider.

Integration tests must not require live transactions unless explicitly approved.

## 21.4 Security Testing

Test:

- Unauthorized access.
- Role restrictions.
- File access.
- Input validation.
- Payment validation.
- Sensitive data access.

## 21.5 UI/UX Testing

Test:

- Desktop.
- Tablet.
- Mobile.
- Forms.
- Navigation.
- Empty states.
- Loading states.
- Error states.
- Confirmation states.

---

# 22. ACCEPTANCE CRITERIA

Every feature must have explicit acceptance criteria before implementation.

A feature may be considered accepted when:

1. The feature follows the approved requirements.
2. The feature functions correctly.
3. Backend validation exists where necessary.
4. Authorization exists where necessary.
5. Database integrity is maintained.
6. Error handling is implemented.
7. The UI is consistent with the approved design.
8. Responsive behavior is verified.
9. Relevant tests pass.
10. No unauthorized functionality is introduced.
11. No existing functionality is broken.
12. The implementation is documented where necessary.

Feature-specific acceptance criteria must be defined before implementation begins.

---

# 23. DEFINITION OF DONE

A feature is considered complete only when:

- Requirements are understood.
- The implementation is approved.
- Existing code has been inspected.
- The feature has been implemented.
- Backend validation is present.
- Authorization is present where applicable.
- Database integrity is maintained.
- Relevant tests are completed.
- UI/UX has been reviewed.
- Responsive behavior has been verified.
- Errors are handled.
- No fake functionality exists.
- No unauthorized scope expansion exists.
- The Project Owner has reviewed the result.

A visually complete page is not automatically a completed feature.

A completed database migration is not automatically a completed feature.

A button that does not perform its intended action is not considered functional.

---

# 24. AI AGENT DEVELOPMENT RULES

## 24.1 Primary Source of Truth

The AI coding agent must read and follow the approved PANEMU PRD.

The PRD is the primary source of product requirements.

Supporting documents must be used according to their scope.

## 24.2 Before Implementation

Before modifying the project, the AI agent must:

1. Read the relevant PRD section.
2. Inspect the existing project.
3. Inspect relevant files.
4. Inspect related routes.
5. Inspect relevant controllers.
6. Inspect relevant models.
7. Inspect relevant migrations.
8. Inspect relevant views.
9. Inspect relevant components.
10. Identify existing functionality.
11. Identify dependencies.
12. Explain the proposed implementation.

## 24.3 No Unapproved Scope Expansion

The AI agent must not:

- Invent new features.
- Change the approved architecture.
- Introduce unnecessary packages.
- Create unnecessary tables.
- Create duplicate components.
- Modify unrelated features.
- Change approved business rules.
- Rebuild working features without justification.

## 24.4 Database Protection

The AI agent must not:

- Drop tables without approval.
- Delete existing data without approval.
- Replace database structures without approval.
- Run destructive migrations without approval.
- Modify production database records without authorization.

## 24.5 Code Protection

The AI agent must:

- Inspect before modifying.
- Preserve existing functionality.
- Avoid duplicate implementations.
- Avoid unnecessary refactoring.
- Explain significant changes.
- Validate the result.

## 24.6 No Fake Functionality

The AI agent must not present:

- Fake payment success.
- Fake tracking.
- Fake analytics.
- Fake AI.
- Fake notifications.
- Fake database operations.
- Fake integrations.

Mock functionality may be used for testing only when explicitly identified as mock or test functionality.

## 24.7 Communication

The AI agent must communicate in Bahasa Indonesia.

The AI agent must:

- Explain the objective.
- Explain important changes.
- Provide commands step-by-step.
- Avoid overwhelming the Project Owner.
- Explain technical concepts when necessary.
- Wait for verification when a step requires user execution.
- Avoid progressing through high-risk operations without approval.

## 24.8 Implementation Workflow

The AI agent must follow:

1. Inspect.
2. Analyze.
3. Propose.
4. Obtain approval when necessary.
5. Implement.
6. Test.
7. Verify.
8. Explain.
9. Record relevant decisions.

---

# 25. CHANGE MANAGEMENT

## 25.1 Change Requests

Changes to PANEMU requirements must be documented.

Change requests may include:

- New features.
- Feature modifications.
- Business rule changes.
- Database changes.
- Architecture changes.
- Integration changes.
- UI/UX changes.

## 25.2 Change Evaluation

Before approving a change, evaluate:

- Purpose.
- Impact.
- Dependencies.
- Complexity.
- Security.
- Database implications.
- UI/UX implications.
- Cost.
- Timeline.
- Existing functionality.

## 25.3 Change Approval

The Project Owner must approve significant changes.

The AI agent must not silently modify the PRD.

Approved changes must be documented.

---

# 26. PROJECT OWNER AUTHORITY

The Project Owner has final authority over:

- Product requirements.
- Feature scope.
- Business rules.
- Architecture decisions.
- UI/UX decisions.
- Database changes.
- Integrations.
- Development priorities.
- Feature approval.
- Project acceptance.

The AI development agent acts as a technical assistant and implementation partner.

The AI agent must not override the Project Owner's approved decisions.

However, the AI agent is expected to provide critical analysis and explain potential risks, technical limitations, security concerns, and alternative approaches before implementation.

---

# FINAL PROJECT PRINCIPLES

PANEMU must be developed according to the following principles:

1. **Business logic before code.**
2. **Functional marketplace before advanced AI.**
3. **Security before convenience.**
4. **Database integrity before rapid implementation.**
5. **Validated functionality before visual claims.**
6. **Maintainable architecture before unnecessary complexity.**
7. **Agricultural marketplace relevance before generic e-commerce features.**
8. **Approved requirements before AI improvisation.**
9. **Tested functionality before declaring completion.**
10. **Project Owner approval before major changes.**

PANEMU must be developed as a reliable, maintainable, and scalable agricultural marketplace, not merely as a collection of UI pages.

---

**Document Status: Draft V2.0 — Revised 11 December 2026; pending owner review of the open decisions in Sections 5 and 7.29.**

## Recommended View Organization

This is a conceptual view organization, not a claim that every path already exists or an instruction to create all modules. Verify the current workspace and approved module scope before adding files.

```text
resources/views/
├── layouts/
│   ├── panel.blade.php          # Shared User Dashboard layout
│   └── admin-panel.blade.php    # Separate Admin Dashboard layout
├── dashboard/                   # Shared User Dashboard sections
│   ├── buyer/                   # Buyer features within the shared dashboard
│   └── seller/                  # Seller features within the shared dashboard
├── admin/                       # Admin-only views, only for approved modules
└── marketplace/
```

The `buyer/` and `seller/` view folders, if used, organize feature pages only. They must not imply separate Buyer and Seller dashboard layouts or navigation shells.
