# Stripe Customer Portal Bridge — LearnDash & BuddyBoss

A custom WordPress plugin that seamlessly connects website users to their Stripe customer accounts — without requiring a separate Stripe login.

Built for a course-selling platform running **LearnDash** and **BuddyBoss**, where customers are business owners who may delegate account management to a third party.

---

## 🧩 Overview

This plugin acts as a bridge between WordPress user accounts and Stripe customer profiles. It allows customers to manage their subscriptions (view, update, cancel) directly from the website's customer portal — no separate Stripe login required.

---

## 🔄 How It Works

### Customer Matching Logic

When a user logs into the website, the plugin attempts to link their account to a Stripe customer profile using a two-step lookup:

1. **Primary Email Match** — The user's WordPress login email is checked against Stripe customer emails. If a match is found, the Stripe Customer ID is saved to the user's WordPress metadata.

2. **Alt Email Fallback** — If no primary email match is found, the plugin fetches Stripe customers in batches of 100 and checks the `alt_email` field stored in each customer's Stripe metadata. Any matches found are recorded.

> ⚠️ Stripe does not provide a native API to query customer metadata directly, so the fallback performs a full customer list scan.

---

## 🏗️ Version History

### v1 — Initial Release

- Introduced the two-step email matching logic (primary email → `alt_email` metadata).
- On first match found, execution stops and the Stripe Customer ID is saved to WordPress user meta.
- A **Connect button** is displayed on the customer portal page, linking the user to their Stripe billing portal.

---

### v2 — Multi-Account Support

**Key client requirement:** Some business owners hire a single person to manage multiple customer accounts. That delegated user must be able to access several Stripe accounts without logging in as each individual customer.

**Changes made:**

- The matching process no longer stops at the first result. It now **scans the full Stripe customer list** and collects **all matching Stripe Customer IDs** for a given user.
- All matched Stripe Customer IDs are saved to the user's WordPress metadata.
- A **dedicated database table** was introduced to store Stripe Customer ID mappings, enabling manual additions and removals outside of the automatic matching process.
- The customer portal now displays **individual buttons per linked Stripe account**, each directing to that specific customer's Stripe billing portal.

---

## 🛠️ Admin Panel

An admin interface is provided within WordPress where administrators can:

- **View** all Stripe customer ID connections.
- **Manually add** a Stripe Customer ID to a user's account.
- **Remove** a Stripe Customer ID from a user's account.

This gives the site administrator full control over the mappings without touching the database directly.

---

## 🗄️ Database

A custom database table stores the Stripe customer ID mappings with support for:

- Multiple Stripe Customer IDs per WordPress user.
- Manual overrides via the admin panel.
- Persistent storage independent of WordPress user meta (used as the source of truth for v2+).

---

## ⚙️ Tech Stack

| Layer | Technology |
|---|---|
| LMS | LearnDash |
| Community / Portal | BuddyBoss |
| Payment Gateway | Stripe |
| Backend | WordPress (PHP) |
| Data Storage | WordPress User Meta + Custom DB Table |

---

## 🔐 Key Concepts

- **No separate Stripe login required** — users manage everything from the website portal.
- **Delegated access** — one WordPress user can be linked to multiple Stripe customer accounts.
- **Admin-controlled mappings** — the admin panel allows manual connection management at any time.
- **Batch API scanning** — Stripe metadata is queried in paginated batches of 100 to work within API constraints.
