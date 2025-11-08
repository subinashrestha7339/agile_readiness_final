# GitHub Upload Instructions

## Prerequisites
1. Install Git for Windows: https://git-scm.com/download/win
2. Create a GitHub account (if you don't have one): https://github.com
3. Create a new repository on GitHub (don't initialize with README)

## Steps to Upload to GitHub

### 1. Open Git Bash or PowerShell in this directory
Navigate to: `C:\Users\Dell\Desktop\xamp\htdocs\agile_readiness_final\agile_readiness_final`

### 2. Initialize Git (if not already done)
```bash
git init
```

### 3. Add all files
```bash
git add .
```

### 4. Make your first commit
```bash
git commit -m "Initial commit: Agile Readiness Tool"
```

### 5. Add your GitHub repository as remote
Replace `YOUR_USERNAME` and `YOUR_REPO_NAME` with your actual values:
```bash
git remote add origin https://github.com/YOUR_USERNAME/YOUR_REPO_NAME.git
```

### 6. Push to GitHub
```bash
git branch -M main
git push -u origin main
```

## Alternative: Using GitHub Desktop
1. Download GitHub Desktop: https://desktop.github.com
2. Sign in with your GitHub account
3. Click "File" > "Add Local Repository"
4. Select this folder
5. Click "Publish repository" to upload to GitHub

## Important Notes
- The `.gitignore` file has been created to exclude sensitive files like `.env`
- Make sure your `.env` file is NOT uploaded (it contains database credentials and API keys)
- The SQL dump file is also excluded from git

