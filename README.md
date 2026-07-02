# Hive — Consumer-to-Consumer (C2C) Marketplace

Hive is a lightweight peer-to-peer e-commerce marketplace built specifically for community asset trading. The system is written entirely in native code to bypass the heavy layout shifts, configuration overhead, and execution limits typical of heavy CMS tools.

## Live Deployment & Submission
* **Production Link:** [http://hivesa.site.je](http://hivesa.site.je)
* **Academic Submission:** Module ITCEA3 — Deliverable 2
* **Developer:** Murendeni Mukhethwa Nelwamondo

---

## Technical Architecture
The system uses a direct native development pipeline focused on speed and strict authorization:
* **Backend:** Structural PHP 8.x handles processing streams, security filtering, and session state control.
* **Database Layer:** Relational MySQL manages transaction logging, active item indices, and user data.
* **UI Presentation:** Semantic HTML5 layouts combined with custom CSS3 styles using a high-contrast brutalist palette (amber accents over deep charcoal bases).
* **Client Scripts:** Vanilla JavaScript handles view states, user interactions, and front-end interface adjustments.

---

## Key Framework Implementations
1. **P2P Listing Flow:** Authenticated consumer profiles can upload items, set localization parameters, and search active inventories.
2. **Role-Based Access Control:** Backend session variables validate user authorization limits before granting route permissions.
3. **Admin Panel Management:** Built-in administration portal that provides full CRUD processing controls over platform accounts and global product matrices.
4. **Wallet Simulation:** An escrow validation mechanism designed to log balance shifts between user statements securely.

---
