FROM node:18-bullseye-slim

WORKDIR /app

# Installer les dépendances système nécessaires
RUN apt-get update && apt-get install -y \
    python3 \
    make \
    g++ \
    curl \
    procps \
    && rm -rf /var/lib/apt/lists/*

# Copier les fichiers de dépendances
COPY package*.json ./

# Installer les dépendances avec une approche plus stable
RUN npm install --no-audit --no-fund --legacy-peer-deps

# Copier le code source
COPY . .

# Exposer le port
EXPOSE 3000

# Commande de démarrage avec variables d'environnement pour éviter les problèmes de mémoire
ENV NODE_ENV=development
ENV NODE_OPTIONS="--max-old-space-size=2048"

# Serve the application in development mode
CMD ["npm", "run", "dev"]
