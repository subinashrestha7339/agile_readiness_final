
# Agile Readiness Tool — Full App

## Setup
1) Create MySQL DB `agile_readiness` and import your SQL (the dump you shared).
2) Copy this folder to your web root www or in the htdocs folder insde xampp, e.g. `AgileReadiness_`.
3) Ensure `.env` is correct (DB creds, keys, APP_URL).
4) Visit `http://localhost/  folder name that you have given .

## Roles
- Log in as admin: use your existing admin user from DB (e.g., `admin@example.com` with the password from DB).
Password: password123

## Features Included
- Auth (login/register/logout), CSRF, sessions
- Tests: list, start, save per-question, submit
- Baseline our algorithms/logic scoring + DeepSeek AI scoring (stored in `ai_results`)
- Results page with sections + AI summary; cohort average
- AI Coaching Chat tied to attempt (`deepseek_chats`)
-Import json to import the bulk questions 
- Courses: list, course view, chapter player, progress mark (`course_progress`)
- Admin analytics + CSV exports

## Notes
- This code expects the schema present in same zip file that i have submitted 
- If YouTube/DeepSeek API keys are invalid or rate-limited, pages still render; AI scoring will fallback to baseline summary.
