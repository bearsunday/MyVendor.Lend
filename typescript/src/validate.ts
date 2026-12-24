// var/json_validate の JSON Schema を読み、使われている語彙だけを解釈する小さな検証器。
// 対応: type, required, properties, minLength, maxLength（文字数=コードポイント）, pattern, anyOf, enum, format: date
import { readFileSync } from "node:fs";
import { join } from "node:path";

type Schema = Record<string, any>;

const ROOT = join(import.meta.dir, "..");

export function loadSchema(name: string): Schema {
  return JSON.parse(readFileSync(join(ROOT, "var/json_validate", name), "utf8"));
}

function typeOf(v: unknown): string {
  if (v === null) return "null";
  if (Array.isArray(v)) return "array";
  if (typeof v === "number") return Number.isInteger(v) ? "integer" : "number";
  return typeof v;
}

function typeMatches(actual: string, expected: string): boolean {
  return actual === expected || (expected === "number" && actual === "integer");
}

export function isDate(s: string): boolean {
  const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(s);
  if (!m) return false;
  const [y, mo, d] = [Number(m[1]), Number(m[2]), Number(m[3])];
  const dt = new Date(Date.UTC(y, mo - 1, d));
  return dt.getUTCFullYear() === y && dt.getUTCMonth() === mo - 1 && dt.getUTCDate() === d;
}

export function isValid(schema: Schema, value: unknown): boolean {
  if (schema.type !== undefined) {
    const types: string[] = Array.isArray(schema.type) ? schema.type : [schema.type];
    const t = typeOf(value);
    if (!types.some((e) => typeMatches(t, e))) return false;
  }
  if (schema.enum !== undefined && !schema.enum.some((e: unknown) => e === value)) return false;
  if (schema.anyOf !== undefined && !schema.anyOf.some((s: Schema) => isValid(s, value))) return false;
  if (typeof value === "string") {
    const len = [...value].length;
    if (schema.minLength !== undefined && len < schema.minLength) return false;
    if (schema.maxLength !== undefined && len > schema.maxLength) return false;
    if (schema.pattern !== undefined && !new RegExp(schema.pattern, "u").test(value)) return false;
    if (schema.format === "date" && !isDate(value)) return false;
  }
  if (typeOf(value) === "object") {
    const obj = value as Record<string, unknown>;
    for (const key of schema.required ?? []) {
      if (!(key in obj) || obj[key] === undefined) return false;
    }
    for (const [key, sub] of Object.entries<Schema>(schema.properties ?? {})) {
      if (obj[key] !== undefined && !isValid(sub, obj[key])) return false;
    }
  }
  return true;
}
