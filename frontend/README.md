# CHECK — Cleaning Operations Management Frontend

**CHECK** is a high-reliability web-based control panel for managing commercial cleaning operations. It serves as the orchestration layer for planning, assigning, and tracking cleaning routines across complex organizational hierarchies.

## 🚀 Milestone 2: Hardened Ingestion & Security

The project has transitioned from a UI prototype to a **production-ready integration layer**. Key achievements in this version:

- **Contract-First Ingestion**: Strict validation against backend JSON Schemas.
- **Stateful Security**: Full integration with **Laravel Sanctum** for Bearer-based authentication.
- **Deterministic Operations**: Implementation of **Idempotency-Key** logic to prevent data duplication.
- **Hybrid Persistence**: Front-to-back synchronization with MySQL (Operational) and MongoDB (Audit History).

## 🛠 Tech Stack

| Layer           | Technology                     |
| :-------------- | :----------------------------- |
| **Framework**   | React 19                       |
| **Bundler**     | Vite 8                         |
| **Styling**     | Tailwind CSS 3                 |
| **HTTP Client** | Axios (with Interceptors)      |
| **Auth**        | Laravel Sanctum (Bearer Token) |

## 🏗 Project Structure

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

## 🔐 Authentication & Security

The application uses **Bearer Token Authentication**.

- **Login**: `Login.jsx` exchanges credentials for a token via `POST /api/auth/token`.
- **Persistence**: The token is stored securely and managed by the `apiClient`.
- **Automatic Injection**: All outgoing requests are intercepted to include the `Authorization: Bearer <token>` header, ensuring seamless access to protected routes.

## 📥 Plan Import Pipeline (The "Wizard")

The `PlanImport.jsx` component implements a robust 4-step process to ensure zero-error data ingestion:

1.  **Validate**: Checks JSON structure against the backend schema.
2.  **Preview**: Displays a business-level summary (Sectors, Tasks, Contact info).
3.  **Normalize**: Shows how the data will be mapped into the relational database.
4.  **Confirm & Import**: Executes the final `POST /api/plans/import`.

### 🛡️ Reliability Features

- **Idempotency**: Every import request includes a unique `Idempotency-Key` (UUID). This allows for safe retries in case of network failure without duplicating records.
- **Transactional Integrity**: Uses the backend's `DB::transaction` support to ensure that either the whole plan is imported or nothing is, preventing partial/corrupt data.

## 🏢 Data Drill-Down

The **Company Management** view (`CompanyList.jsx`) now operates on live data:

- **Companies**: Fetched on component mount.
- **Locations**: Dynamically fetched upon company selection.
- **Areas**: Fetched upon location selection.
  _All data is rendered directly from the MySQL operational store, replacing previous mock fixtures._

## 🔌 API Client (`apiClient.js`)

Our centralized Axios instance is the brain of the communication layer:

- **Base URL**: Configured via `VITE_API_URL`.
- **Request Interceptor**: Injects the Bearer Token and common headers.
- **Response Interceptor**:
  - Unwraps `{ data, meta }` envelopes.
  - Normalizes error responses (401 Unauthorized, 409 Conflict, 422 Validation Error).
  - Provides a global fallback for "Server Unreachable" scenarios.

## 🚦 Monitoring & Health

The `Layout` component provides real-time infrastructure visibility:

- **Liveness (`/api/health`)**: Confirms the app is up.
- **Readiness (`/api/ready`)**: A deeper check confirming the backend's connection to **MySQL, MongoDB, and Redis**.

| Status          | Color     | Meaning                                               |
| :-------------- | :-------- | :---------------------------------------------------- |
| **Healthy**     | 🟢 Green  | All systems operational.                              |
| **Degraded**    | 🟡 Yellow | App is up, but a dependency (e.g., Mongo) is failing. |
| **Unreachable** | 🔴 Red    | Backend or Network is down.                           |
