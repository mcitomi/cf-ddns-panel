FROM node:22-alpine

# Home dir
WORKDIR /usr/src/app

# Másoljuk a csomagkezelő fájlokat (ha már léteznek)
COPY package*.json ./

# npm i
RUN npm install

# docker így inditja a node projektet
CMD ["node", "src/index.js"]