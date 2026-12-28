# Konnek (Next.js + PHP API + MySQL)

Browser -> Next.js on Vercel -> PHP API on your host -> MySQL. The database is never exposed.

## 1. API on your hosting
1. Back up the database first.
2. In cPanel create a NEW database user for i5753584_dzsi1 with only SELECT and INSERT.
3. Create a subdomain (e.g. api.yourdomain.com) with HTTPS, outside WordPress. Needs PHP 8+ with pdo_mysql.
4. Upload api/index.php and config.sample.php, rename the sample to config.php and fill it in.

## 2. Run in VS Code (needs Node.js 20.9+)
    cd web
    copy .env.example .env.local    (then edit it)
    npm install
    npm run dev                     -> http://localhost:3000

## 3. Git and Vercel
    git init
    git add .
    git commit -m "Konnek first version"
Create a PRIVATE GitHub repo, run the two push commands it shows, then import it in Vercel.
Set Root Directory to "web" and add API_URL and API_KEY under Environment Variables.

## Not moved yet
Sign-up, password reset, profiles, images, reactions, comments, messages, notifications,
groups, pages, jobs, events, boosts, admin. Keep WordPress running until these are done.
