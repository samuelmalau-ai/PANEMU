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
**Last Updated:** 30 November 2026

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

Farmers can:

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

Buyers are users who purchase agricultural products through PANEMU.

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

Resellers may:

- Discover bulk products.
- Compare supplier prices.
- Purchase products in larger quantities.
- Access applicable wholesale pricing.
- Negotiate prices with sellers.
- Manage purchasing activities.

Reseller functionality may coexist with Buyer functionality.

## 4.4 Administrator

Administrators are authorized personnel responsible for marketplace operations.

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

Administrative access must be controlled by permissions.

---

# 5. USER ROLES AND PERMISSIONS

## 5.1 Multi-Role Account

PANEMU must support multiple roles within a single user account.

A single account may simultaneously have:

- Buyer.
- Farmer.
- Reseller.

Users must not be forced to create separate accounts for different marketplace activities.

## 5.2 Role Assignment

Roles must be managed through a controlled role and permission system.

The system must not rely solely on frontend visibility to enforce permissions.

Permissions must be validated on the backend.

## 5.3 Administrator Roles

The initial administrative role structure is:

### Super Admin

Responsible for:

- System-wide configuration.
- Administrative account management.
- Role and permission management.
- Critical marketplace operations.
- Access to privileged system functions.

### Admin Operasional

Responsible for operational tasks according to assigned permissions.

Possible responsibilities include:

- Seller verification.
- Product moderation.
- Order issue management.
- Transaction monitoring.
- Refund and dispute processing.
- Reports.

The actual permission assignment must be defined before implementation.

## 5.4 Authorization Requirements

Every protected action must be validated using backend authorization.

Examples:

- Sellers cannot edit another seller's products.
- Buyers cannot access another buyer's private order information.
- Administrators cannot perform actions beyond their assigned permissions.
- Sensitive administrative actions must be recorded in audit logs.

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
- Payment gateway integration, subject to implementation and provider validation.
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

## 7.4 Seller Store Management

Farmers must be able to manage:

- Store name.
- Store description.
- Store location.
- Store image.
- Store contact information.
- Store status.
- Store information.
- Seller settings.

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

## 7.13 Checkout

Checkout must provide a structured purchasing process.

The checkout process must include:

- Product review.
- Quantity validation.
- Address selection.
- Shipping method selection, where applicable.
- Shipping fee calculation, where applicable.
- Payment method selection.
- Order confirmation.
- Transaction summary.

An MVP checkout may contain products from exactly one seller. Products from different sellers must be checked out separately.

## 7.14 Order Management

PANEMU must provide buyer and seller order management.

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

Orders must preserve transaction snapshots.

## 7.15 Transaction Lifecycle

The final transaction lifecycle must be approved before implementation.

Proposed lifecycle:

1. Order created.
2. Payment pending.
3. Payment confirmed.
4. Seller processing.
5. Shipment or pickup preparation.
6. Shipped or ready for pickup.
7. Delivered or received.
8. Completed.

Possible alternative states:

- Cancelled.
- Payment failed.
- Refund pending.
- Partially refunded.
- Refunded.
- Disputed.

The actual lifecycle must account for payment and fulfillment differences.

Order statuses must not be changed arbitrarily.

Status transitions must be validated.

## 7.16 Quantity-Based Pricing (Tier Pricing)

PANEMU must support quantity-based pricing for eligible products.

The MVP uses one fixed price per product unit. Quantity-based tier pricing is deferred to Phase 2.

Sellers may define pricing tiers based on purchase quantity.

Example:

| Quantity      | Price per unit |
| ------------- | -------------: |
| 1–9 kg        |       Rp10.000 |
| 10–49 kg      |        Rp9.000 |
| 50 kg or more |        Rp8.000 |

The example is illustrative only.

### Tier Pricing Rules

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
- Validate the offer before order creation.
- Avoid modifying existing transaction snapshots.
- Have defined expiration behavior.

Negotiated pricing must not automatically become a permanent product price.

The final offer-to-order workflow must be approved.

## 7.18 Chat and Communication

PANEMU may provide buyer and seller communication.

Chat may support:

- Buyer and seller conversations.
- Product-related discussions.
- Order-related discussions.
- Offer negotiations.
- Notifications.
- Conversation history.

Chat implementation priority is Phase 2 unless required for an approved MVP workflow.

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

## 7.22 Buyer Dashboard

The buyer dashboard must provide:

- Order summary.
- Order history.
- Order tracking.
- Wishlist.
- Notifications.
- Address management.
- Account management.
- Relevant purchasing information.

## 7.23 Seller Center

The Seller Center must provide organized navigation for seller operations.

The primary seller navigation structure should be grouped into:

1. Dashboard.
2. Products.
3. Orders.
4. Offers.
5. Store.
6. Finance.
7. Analytics.
8. Settings.

The navigation must avoid unnecessary complexity.

Seller Center must provide:

- Product management.
- Inventory management.
- Listing expiration management.
- Order management.
- Offer management.
- Shipping management.
- Store management.
- Financial information.
- Seller notifications.

## 7.24 Shipping Management

PANEMU must support shipment-related order management.

Potential shipping options:

- Seller-managed delivery.
- Buyer pickup.
- Third-party logistics.

For MVP, shipping is coordinated manually through seller-managed delivery or buyer pickup. The seller must confirm the shipping method, final fee, and estimated timing before payment.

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

PANEMU intends to support online payments through a payment gateway.

Midtrans Snap is the preferred candidate for initial payment gateway integration, subject to validation and approval.

Payment gateway functionality must include:

- Payment initiation.
- Payment status.
- Payment confirmation.
- Payment failure.
- Payment expiration.
- Payment reconciliation.
- Transaction reference.
- Payment notifications.

Payment status must be validated using secure backend mechanisms.

Frontend payment success screens must not independently determine payment status.

Payment gateway webhook handling must be validated and secured.

PANEMU must not claim to support escrow, split payments, or automated seller settlements unless the payment provider and business model have been verified.

Real payment processing must not be enabled until the provider, fund-receipt flow, seller settlement, and refund flow have been verified and approved. Until then, payment screens must not report a real payment as successful.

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

Seller payout mechanisms must be verified before implementation.

A PANEMU internal balance must not be treated as an actual bank account or legally equivalent stored-value wallet without an approved financial model and appropriate provider/legal validation.

The MVP does not charge a PANEMU commission or buyer service fee. Seller balances and payout features are deferred until their business and provider rules are approved. Any payment-provider fee may only be shown after it has been verified.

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

## 7.29 Admin Dashboard

The admin dashboard must support marketplace operations.

It must prioritize operational tasks rather than vanity metrics.

Potential dashboard sections:

- User overview.
- Seller verification.
- Product moderation.
- Orders.
- Payment monitoring.
- Refunds.
- Disputes.
- Reports.
- Announcements.
- System activity.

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

## 7.32 Product Moderation

Administrators may review products.

Moderation may include:

- Product review.
- Product approval.
- Product rejection.
- Product suspension.
- Product reporting.
- Moderation history.

Product moderation must not unnecessarily destroy product history.

## 7.33 Order and Transaction Administration

Administrators may monitor transactions and order issues.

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

Stock quantities must be validated before order confirmation.

The system must prevent invalid stock operations.

Stock changes must be recorded where appropriate.

The implementation must prevent overselling caused by concurrent transactions.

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

## 8.7 Quantity-Based Pricing

Quantity-based pricing must be validated.

The applicable tier must be determined based on the approved quantity rules.

The price used during an order must be preserved.

## 8.8 Offer Pricing

Negotiated prices must be associated with the relevant offer and order.

Negotiation history must be preserved.

## 8.9 Transaction Integrity

Orders must preserve:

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

---

# 9. TRANSACTION LIFECYCLE

The final transaction lifecycle must be approved before implementation.

The proposed transaction flow is:

1. Buyer selects products.
2. Buyer reviews cart.
3. Buyer selects address or pickup arrangement.
4. Buyer selects shipping method.
5. Buyer selects payment method.
6. Buyer confirms checkout.
7. PANEMU creates the order.
8. PANEMU initiates payment.
9. Payment is validated.
10. Seller receives the order.
11. Seller prepares the order.
12. Seller fulfills the order.
13. Order is delivered or received.
14. Order is completed according to the approved completion rules.

### Alternative Transaction States

The system may support:

- Pending payment.
- Payment expired.
- Payment failed.
- Pending seller confirmation.
- Processing.
- Ready for pickup.
- Shipped.
- Delivered.
- Completed.
- Cancelled.
- Refund pending.
- Refunded.
- Disputed.

These states must not be implemented as an arbitrary collection of statuses.

The final state machine must define:

- Valid transitions.
- Transition actors.
- Transition conditions.
- Transition consequences.
- Inventory effects.
- Payment effects.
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

The designs must be audited before implementation.

The design reference must not be treated as an unquestionable source of business logic.

If a design conflicts with this PRD:

1. The conflict must be identified.
2. The Project Owner must be informed.
3. The business rule must be clarified.
4. The design must be updated if necessary.
5. Implementation must follow the approved decision.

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
- product_stocks.
- product_listing_history.

The approved initial MVP schema includes categories, products, product_images, and product_listing_histories. Product stock is stored on the product record for MVP; a separate stock ledger is not included in this initial schema.

### Pricing

- product_price_tiers.
- product_price_history.

### Transactions

- carts.
- cart_items.
- orders.
- order_items.
- order_status_histories.

### Offers

- offers.
- offer_histories.

### Payment

- payments.
- payment_transactions.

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

---

# 14. SECURITY AND PRIVACY

## 14.1 Authentication

PANEMU must use secure authentication mechanisms.

Authentication must be validated on the backend.

## 14.2 Authorization

Authorization must be enforced on the backend.

Role and permission checks must not rely exclusively on frontend controls.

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

- Use approved payment gateway mechanisms.
- Validate payment notifications.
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
| Midtrans Snap                 | Payment gateway           | Candidate, pending implementation validation |
| WhatsApp provider/API         | OTP and notifications     | Pending validation                           |
| Email service                 | OTP and notifications     | Pending implementation                       |
| Google Maps or OpenStreetMap  | Geographic discovery      | Pending decision                             |
| Logistics provider            | Shipping and tracking     | Pending decision                             |
| Gemini API                    | AI agricultural assistant | Future integration                           |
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

### Transactions

- Order creation.
- Order status management.
- Payment integration, subject to approved integration scope.
- Shipping management, subject to approved workflow.
- Order tracking, subject to approved workflow.

### Admin

- Admin dashboard.
- User management.
- Seller verification.
- Product moderation.
- Order monitoring.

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

- A checkout contains products from one seller only.
- Product prices are fixed per unit; sellers may set a minimum purchase quantity. Tier pricing and negotiation are deferred.
- New products require administrator approval before publication.
- Shipping is coordinated manually through seller-managed delivery or buyer pickup; the seller confirms the final fee and estimated timing before payment.
- Real payments are enabled only after the provider and complete fund-receipt, settlement, and refund flows are verified. The MVP does not claim escrow, platform commission, buyer service fees, internal balances, or automated payouts.
- Refund and dispute management is deferred to Phase 2.
- Operational screens use real application data. Prototype/seed examples must be labeled, and missing data must use empty states.
- The approved primary brand color is `#00773B`.

---

# 19. DEFERRED FEATURES

The following features may be implemented after the core marketplace is validated.

## Phase 2 Candidates

- Quantity-based pricing.
- Offer and negotiation.
- Chat.
- Reviews.
- Advanced seller analytics.
- Advanced buyer dashboard.
- Wishlist.
- Advanced notifications.
- Refund and dispute management.
- Seller financial management.
- Payout management.
- Advanced administrative operations.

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

- Buyer dashboard.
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

**Document Status: Draft V2.0 — Pending Project Owner Review and Final Business Rule Decisions.**

**BERIKUT AKAN MENJADI STRUKTUR DARI FOLDER DAN FILE YANG AKAN MENJADI PONDASI TAMPILAN KITA**

PANEMU/
│
├── app/
│ ├── Actions/
│ ├── Console/
│ ├── Http/
│ │ ├── Controllers/
│ │ │ ├── Auth/
│ │ │ ├── Buyer/
│ │ │ ├── Farmer/
│ │ │ ├── Admin/
│ │ │ └── Marketplace/
│ │ ├── Middleware/
│ │ └── Requests/
│ ├── Models/
│ ├── Notifications/
│ ├── Policies/
│ └── Services/
│
├── bootstrap/
│
├── config/
│
├── database/
│ ├── factories/
│ ├── migrations/
│ └── seeders/
│
├── public/
│ ├── images/
│ ├── icons/
│ └── build/
│
├── resources/
│ ├── css/
│ │ └── app.css
│ │
│ ├── js/
│ │ └── app.js
│ │
│ └── views/
│ ├── layouts/
│ │ ├── app.blade.php
│ │ ├── guest.blade.php
│ │ ├── buyer.blade.php
│ │ ├── seller.blade.php
│ │ └── admin.blade.php
│ │
│ ├── components/
│ │ ├── ui/
│ │ ├── navigation/
│ │ ├── forms/
│ │ └── marketplace/
│ │
│ ├── auth/
│ │
│ ├── marketplace/
│ │ ├── home.blade.php
│ │ ├── search.blade.php
│ │ ├── categories.blade.php
│ │ └── product-detail.blade.php
│ │
│ ├── buyer/
│ │ ├── dashboard/
│ │ ├── cart/
│ │ ├── checkout/
│ │ ├── orders/
│ │ ├── offers/
│ │ ├── wishlist/
│ │ └── settings/
│ │
│ ├── seller/
│ │ ├── dashboard/
│ │ ├── products/
│ │ ├── inventory/
│ │ ├── orders/
│ │ ├── offers/
│ │ ├── shipping/
│ │ ├── finance/
│ │ └── settings/
│ │
│ ├── admin/
│ │ ├── dashboard/
│ │ ├── users/
│ │ ├── sellers/
│ │ ├── products/
│ │ ├── orders/
│ │ ├── payments/
│ │ ├── reports/
│ │ └── settings/
│ │
│ └── errors/
│
├── routes/
│ ├── web.php
│ └── console.php
│
├── storage/
│
├── tests/
│ ├── Feature/
│ └── Unit/
│
├── .github/
│ └── copilot-instructions.md
│
├── PRD.md
├── PROJECT_STRUCTURE.md
├── UI_UX_SPECIFICATION.md
├── USER_FLOWS.md
├── DATABASE_SPECIFICATION.md
├── SECURITY_SPECIFICATION.md
└── IMPLEMENTATION_ROADMAP.md
