# CHECK — Cleaning Operations Management Frontend

**CHECK** is a web-based control panel for managing commercial cleaning operations. It enables supervisors and operators to plan, assign, schedule, and track cleaning routines across multiple companies, locations, and areas.

## Tech Stack

| Layer       | Technology          |
|-------------|---------------------|
| Framework   | React 19            |
| Bundler     | Vite 8              |
| Styling     | Tailwind CSS 3      |
| HTTP Client | Axios               |
| Language    | JavaScript (ES Modules) |

## Project Structure

```
src/
├── App.jsx                # Root component – routing & authentication gate
├── main.jsx               # Application entry point (React DOM)
├── index.css              # Global styles & Tailwind directives
│
├── components/            # UI Components (see catalog below)
│   ├── Layout.jsx
│   ├── Login.jsx
│   ├── TaskList.jsx
│   ├── CompanyList.jsx
│   ├── AssignmentList.jsx
│   ├── OperatorList.jsx
│   ├── RoutineView.jsx
│   ├── PlanImport.jsx
│   ├── Settings.jsx
│   ├── Indicators.jsx
│   └── Tetris.jsx
│
├── services/              # API communication layer
│   └── apiClient.js
│
├── utils/                 # Shared helper functions
│   └── dateFormatter.js
│
└── assets/                # Static assets (images, icons)
```

## Component Catalog

### Core

| Component | File | Description |
|-----------|------|-------------|
| **Layout** | `Layout.jsx` | Application shell with a fixed sidebar navigation and a top header bar. Includes a real-time API health indicator that polls the backend every 60 seconds. |
| **Login** | `Login.jsx` | Authentication screen with email/password form. Styled with the brand green card over a dark, dotted background. |

### Operational Views

| Component | File | Description |
|-----------|------|-------------|
| **TaskList** | `TaskList.jsx` | Displays all tasks for a given planner document. Supports selecting a task to view its full details fetched from the API. |
| **AssignmentList** | `AssignmentList.jsx` | Operator-facing "My Shift" view showing today's assigned cleaning tasks as cards. Supports start, pause, and complete actions via modal. |
| **RoutineView** | `RoutineView.jsx` | Dual-panel view showing a routine summary alongside its hierarchical tree structure (sectors → areas → tasks). |
| **Tetris** | `Tetris.jsx` | Visual weekly scheduling tool ("Operational Dispenser"). Tasks are displayed as draggable blocks that can be placed into day slots within operator work modules (8h/4h). |

### Management Views

| Component | File | Description |
|-----------|------|-------------|
| **CompanyList** | `CompanyList.jsx` | Three-level drill-down: Companies → Locations → Areas. Each level fetches data from the API on selection. |
| **OperatorList** | `OperatorList.jsx` | CRUD interface for managing cleaning operators. Includes a creation form with role and contact fields. |
| **PlanImport** | `PlanImport.jsx` | Three-step import wizard for ingesting planner JSON: Validate → Preview → Normalize to DB. Each step calls a dedicated API endpoint. |

### Analytics & Configuration

| Component | File | Description |
|-----------|------|-------------|
| **Indicators** | `Indicators.jsx` | Dashboard of SVG gauge charts organized into three sections: Planning, Scheduling & Assignment, and Execution. Filterable by company and period. |
| **Settings** | `Settings.jsx` | User profile display and password change form with client-side validation. |

## Services

### `apiClient.js`

Centralized Axios instance pre-configured with:

- **Base URL**: reads from `VITE_API_URL` environment variable, appends `/api`
- **Headers**: enforces `Content-Type: application/json`
- **Response interceptor**: unwraps the backend's `{ data, meta }` envelope
- **Error interceptor**: normalizes backend error envelopes (`{ code, message, details, status }`) and provides a fallback for network errors

## Utilities

### `dateFormatter.js`

Exports `formatUTCTime(utcString)` — converts ISO 8601 UTC timestamps into the user's local timezone using `Intl.DateTimeFormat` (e.g., `"2026-03-10T13:00:00Z"` → `"10 mar, 10:00"`).

## Environment Variables

Create a `.env` file at the project root:

```env
# Backend API base URL
VITE_API_URL=http://204.168.128.144:8088

# Application display name
VITE_APP_NAME="CHECK"

# Environment (local | staging | production)
VITE_APP_ENV=production
```

## Getting Started

```bash
# 1. Install dependencies
npm install

# 2. Start the development server
npm run dev

# 3. Build for production
npm run build
```

The development server runs at `http://localhost:5173` by default.

## API Health Check

The `Layout` component polls `GET /api/health` every 60 seconds and displays a status indicator in the header:

| Indicator  | Meaning                   |
|------------|---------------------------|
| 🟡 Yellow (pulsing) | Checking connection    |
| 🟢 Green            | API is healthy         |
| 🔴 Red              | API is unreachable     |
