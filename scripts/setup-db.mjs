import fs from "node:fs";
import path from "node:path";
import { fileURLToPath } from "node:url";
import mysql from "mysql2/promise";
import dotenv from "dotenv";

const here = path.dirname(fileURLToPath(import.meta.url));
const root = path.resolve(here, "..");
const dbDir = path.join(root, "database");

dotenv.config({ path: path.join(root, ".env"), quiet: true });
dotenv.config({ path: path.join(root, ".env.local"), quiet: true });

const env = {
  host: process.env.DB_HOST ?? "127.0.0.1",
  port: Number(process.env.DB_PORT ?? 3307),
  adminUser: process.env.DB_ADMIN_USER ?? "root",
  adminPassword: process.env.DB_ADMIN_PASSWORD ?? "transit_root",
  appUser: process.env.DB_USER ?? "transit_app",
  appPassword: process.env.DB_PASSWORD ?? "transit_app_pw",
  database: process.env.DB_NAME ?? "city_transit_hub",
};

function splitStatements(sql) {
  return sql
    .replace(/^\s*--.*$/gm, "")
    .split(/;\s*(?:\r?\n|$)/)
    .map((s) => s.trim())
    .filter(Boolean);
}

async function runFile(conn, file) {
  const statements = splitStatements(fs.readFileSync(file, "utf8"));
  for (const stmt of statements) {
    await conn.query(stmt);
  }
  console.log(`  ✓ ${path.relative(root, file)} (${statements.length} statements)`);
}

async function main() {
  console.log(`Connecting to MySQL at ${env.host}:${env.port} as ${env.adminUser}...`);
  const conn = await mysql.createConnection({
    host: env.host,
    port: env.port,
    user: env.adminUser,
    password: env.adminPassword,
    multipleStatements: false,
    infileStreamFactory: (file) => fs.createReadStream(path.resolve(dbDir, file)),
  });

  await conn.query("SET GLOBAL local_infile = 1").catch(() => {});

  await runFile(conn, path.join(dbDir, "create.sql"));
  await runFile(conn, path.join(dbDir, "load.sql"));
  await runFile(conn, path.join(dbDir, "views.sql"));

  await conn.query(`CREATE USER IF NOT EXISTS ?@'%' IDENTIFIED BY ?`, [env.appUser, env.appPassword]);
  await conn.query(`ALTER USER ?@'%' IDENTIFIED BY ?`, [env.appUser, env.appPassword]);
  await conn.query(
    `GRANT SELECT, INSERT, UPDATE, DELETE, SHOW VIEW ON \`${env.database}\`.* TO ?@'%'`,
    [env.appUser],
  );
  console.log(`  ✓ app account '${env.appUser}' granted SELECT/INSERT/UPDATE/DELETE on ${env.database}`);

  await conn.query(`USE \`${env.database}\``);
  const tables = [
    "ROUTE",
    "VEHICLE",
    "EMPLOYEE",
    "DRIVER",
    "MECHANIC",
    "DISPATCHER",
    "FLEET_MANAGER",
    "DBA",
    "TRIP",
    "MAINTENANCE",
  ];
  console.log("\nRow counts:");
  for (const t of tables) {
    const [[row]] = await conn.query(`SELECT COUNT(*) AS n FROM ${t}`);
    console.log(`  ${t.padEnd(14)} ${row.n}`);
  }
  await conn.end();
  console.log("\nDatabase ready.");
}

main().catch((err) => {
  console.error("\nDatabase setup failed:", err.message);
  if (err.code === "ECONNREFUSED") {
    console.error("Is MySQL running? Start it with: npm run db:up");
  }
  process.exit(1);
});
