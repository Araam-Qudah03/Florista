import data from "./products.json";
import featured from "./featured.json";
export type Product = (typeof data)[number] & { options?: string[] };
export const products: Product[] = data;
export const byId = (id: string) => products.find((p) => p.id === id)!;
export const picks = featured.map((id) => byId(String(id)));
export type Line = { id: string; qty: number; note: string; option: string };
export function valid(p: Product, line: Line) {
  return (
    Number.isInteger(line.qty) &&
    line.qty > 0 &&
    line.qty <= p.stock &&
    (!p.options?.length || p.options.includes(line.option))
  );
}
export function normalize(s: string) {
  return s
    .toLowerCase()
    .replace(/[أإآٱ]/g, "ا")
    .replace(/[ً-ٟـ]/g, "")
    .replace(/ى/g, "ي")
    .replace(/ة/g, "ه")
    .trim();
}
export function total(lines: Line[]) {
  return lines.reduce((a, l) => a + byId(l.id).price * l.qty, 0);
}
export function check(lines: Line[]) {
  return (
    lines.length > 0 &&
    lines.every(
      (l) =>
        valid(byId(l.id), l) &&
        lines.filter((x) => x.id === l.id).reduce((s, x) => s + x.qty, 0) <=
          byId(l.id).stock,
    )
  );
}
export const demo = { otp: "246810", fee: 2, branches: [] as string[] };
import routes from "./routes.json";
export function resolveProduct(path: string, sku: string | null) {
  if (sku) return products.find((a) => a.id === sku && a.sourcePath === path);
  const id = (routes as Record<string, string>)[path];
  return products.find((p) => p.id === id);
}
