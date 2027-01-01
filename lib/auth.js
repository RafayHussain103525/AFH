import { createHmac, timingSafeEqual } from "node:crypto";

const SECRET = process.env.JWT_SECRET || "dev-secret";
const TTL_MIN = Number(process.env.JWT_EXPIRE_MINUTES || 720);

const b64url = (buf) =>
  Buffer.from(buf).toString("base64").replace(/\+/g, "-").replace(/\//g, "_").replace(/=+$/, "");
const fromB64url = (str) => Buffer.from(str.replace(/-/g, "+").replace(/_/g, "/"), "base64");

export function signToken(username) {
  const payload = b64url(JSON.stringify({ u: username, exp: Date.now() + TTL_MIN * 60_000 }));
  const sig = b64url(createHmac("sha256", SECRET).update(payload).digest());
  return `${payload}.${sig}`;
}

export function verifyToken(token) {
  if (!token || !token.includes(".")) return null;
  const [payload, sig] = token.split(".");
  const expected = createHmac("sha256", SECRET).update(payload).digest();
  const given = fromB64url(sig);
  if (given.length !== expected.length || !timingSafeEqual(given, expected)) return null;
  try {
    const data = JSON.parse(fromB64url(payload).toString("utf8"));
    if (!data.exp || data.exp < Date.now()) return null;
    return data;
  } catch {
    return null;
  }
}

export async function hashPassword(pw) {
  return Bun.password.hash(pw, { algorithm: "argon2id", memoryCost: 19456, timeCost: 2 });
}

export async function verifyPassword(pw, hash) {
  try { return await Bun.password.verify(pw, hash); } catch { return false; }
}
