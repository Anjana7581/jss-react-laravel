# React storefront — how it works

The customer-facing website is now a React app. Laravel still runs the backend,
the database and the **whole admin panel** (unchanged).

## Run it
    composer install
    npm install
    php artisan migrate            # no new tables were added
    npm run dev                    # development (Vite + React hot reload)
    npm run build                  # production build (do this before deploying)

## Where things are
| What | Where |
|---|---|
| React pages | `resources/js/store/pages` |
| Header / footer / drawer | `resources/js/store/components/Layout.jsx` |
| Product card | `resources/js/store/components/ProductCard.jsx` |
| Design (CSS) — unchanged | `public/storefront/css/styles.css`, `orbit.css` + `resources/js/store/styles` |
| Page shell (title, share image, header data) | `resources/views/storefront.blade.php` |
| JSON API used by React | `app/Http/Controllers/Api/Store` (routes: `/api/store/*` in `routes/web.php`) |
| Emails | `app/Mail`, `resources/views/emails`, `app/Support/MailSender.php` |

## New on the home page
* **New Arrivals** — latest 8 products.
* **Shop by Brand** — brand tabs, each showing that brand's latest 4 products.
Both appear only when products / brands exist. Edit in `resources/js/store/pages/Home.jsx`.

## Emails (set your SMTP in `.env`, see `.env.example`)
1. Welcome — after sign-up
2. Order confirmed — after COD fee / online payment succeeds (sent to the checkout email, or account email)
3. Order status — when admin sets an order to confirmed / shipped / delivered / cancelled
4. Password reset — new "Forgot password?" link on the sign-in page
A failed email is only logged (`storage/logs`); it never blocks an order.

## Removed (replaced by React)
Old Blade storefront views (`resources/views/store`, `layouts/store|account`, `components/store`),
`app/Http/Controllers/Store/*`, `public/storefront/js/main.js`, Blade sign-in/sign-up pages.
