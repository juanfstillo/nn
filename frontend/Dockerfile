# Development image: dependencies baked in; application source is mounted at runtime.
FROM node:22-alpine

WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci

EXPOSE 5173

# Source and node_modules overlay come from Compose volumes.
CMD ["npm", "run", "dev"]
