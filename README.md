# HireSwipe (Phase 1)

A swipe-style job matching website. Employers see one candidate at a time, job seekers see one job at a time. When both are interested, or an invitation is accepted, an interview with a video-call link is created.

Built with plain PHP 8, MySQL/MariaDB, HTML, CSS and JavaScript. No framework and no build step.

The look: light gradients, 3D icons, and a front page whose scene turns in 3D as you scroll. Job seekers see sky blue, employers see peach, and a match mixes the two.

## Set up on XAMPP

1. Copy the `hireswipe` folder into `C:\xampp\htdocs\`.
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Open phpMyAdmin, choose **Import**, and import `database/hireswipe.sql`. It creates the database, the tables, the lists and the sample data. Importing it again resets everything to the sample data.
4. Check `config/config.php`. If it is missing (for example after a Git clone), copy `config/config.example.php` to `config/config.php`. Set `port` to the port phpMyAdmin shows, for example `3306` or `3307`.
5. Open <http://localhost/hireswipe/>.

On Ubuntu, Apache must be able to write to `storage/`. Without Apache you can also run `php -S localhost:8000 -t public` inside the folder and open <http://localhost:8000/>.

The map pictures, address search and video calls need internet. Without it you can still click the map to place the pin.

## Sample accounts

Password for all of them: `Password@123` (test data only)

| Email | What it shows |
|---|---|
| `employer@hireswipe.test` | Employer with jobs, applicants, invitations and an interview |
| `seeker@hireswipe.test` | Job seeker with 2 pending invitations. Accepting the first card (Fleet App Developer) makes a match |
| `both@hireswipe.test` | Both roles in one account, for Switch user |
| `new@hireswipe.test` | No profile yet, opens the role choice |
| `expired@hireswipe.test` | Free trial has ended, opens the plans page |

All sample people and companies are invented.

## Folders

```
public/        the only folder the browser needs: index.php, CSS, JS, fonts
app/routes.php every page, its controller and who may open it
app/core/      database, session, sign-in, uploads, errors, paging
app/models/    SQL queries, validation (ProfileFields), matching rules (MatchMaker)
app/controllers/  one class per area
app/views/     HTML templates
app/lang/en.php   messages and labels
config/        settings (config.php is not committed)
database/      hireswipe.sql
tools/         scripts that made the 3D icons (not needed to run the site)
storage/       uploads, logs and sessions, blocked from the browser
docs/          user guide
```

A request goes: `public/index.php` checks sign-in, role, plan and CSRF, then calls the controller from `routes.php`. The controller uses models and shows a view.

## Where each requirement is

| Requirement | Main file |
|---|---|
| A1-A7 Account, OTP, Google | `AuthController`, `Auth` |
| B1-B8, C1-C9 Role choice and setup | `SetupController`, `ProfileFields` |
| D1-D8 Job cards | `HomeController`, `Job::deck`, `app.js` |
| E1-E7 Apply tab | `ApplyController`, `Paging` |
| F1-F5 Candidate cards | `HomeController`, `Seeker::deck` |
| G1-G8 Jobs | `JobController` |
| H1-H8 Search, invite, applicants | `SearchController`, `Seeker::search` |
| I1-I4 Interviews | `MatchMaker`, `InterviewController` |
| J1-J4 Notifications | `Notification`, `NotificationController` |
| K1-K6, C10 Profile | `ProfileController` |
| L1-L3 Plans | `PlanController`, `Subscription` |

## Design and motion

| Part | File |
|---|---|
| Colours, buttons, cards, all app screens | `public/assets/css/app.css` |
| Swipe cards: stack in depth, tilt, drag, match pop-up | `public/assets/js/app.js` |
| Front page 3D scroll story | `app/views/public/welcome.php`, `landing.css`, `landing.js` |
| 3D icons (rendered in Blender) | `public/assets/icons3d/` |

- The front page has no 3D library. `landing.js` reads the scroll position and sets CSS 3D transforms from the `TRACKS` table.
- List rows stand up as they scroll into view. Firefox may show them flat, because this uses CSS scroll timelines.
- If the computer is set to reduce motion, the site shows everything without animation.

## Security

- Passwords are hashed with `password_hash`.
- Every query is a PDO prepared statement.
- Every POST needs a CSRF token. Every printed value is escaped with `e()`.
- Each query checks that the record belongs to the signed-in user.
- Uploads are checked on the server, renamed randomly and served through `FileController`, which checks permission.
- Real errors go to `storage/logs/app.log`. Users see a friendly message.

## Working assumptions (to confirm with the client)

- **OTP:** a test OTP is shown on screen. The step can be skipped, because it is a "Should" requirement.
- **Prices and currency:** plans say "Price to be confirmed". Salaries use ₹. Both are in `config.php`.
- **Interview:** created on mutual interest and on an accepted invitation. There is one interview per job seeker and job. No date is set, because calendar scheduling is out of scope.
- **Accepting a candidate card** covers all jobs of that employer. It matches jobs the person already liked, or likes later.
- **Meeting service:** Jitsi Meet. The public server may ask the first person in a room to sign in.
- **Tickets:** licences and certificates.
- **Rejected cards** never come back.
- **Invitations** always need a job, so an employer posts a job first.
- **Text fields** allow letters, digits, spaces, dot and underscore, as section 10 says. This refuses names such as `O'Brien` or `C++ Developer`. Ask the client if this should be wider.
- **Age** must be 15 to 100.
- **An ended trial or plan** opens the plans page until a plan is chosen.

## Not in this version

- Reminder, promotional and renewal switches are saved, but Phase 1 does not send those notifications.
- Email and browser push (J5, "Could").
- Google sign-in needs your own client ID and secret in `config.php`.
- Payments, chat, Facebook, an admin panel and built-in video are out of scope.

## Credits

Leaflet (BSD-2), OpenStreetMap map data, Figtree and Gabarito fonts (OFL). The 3D icons, avatars and logos were made for this project with Blender.
