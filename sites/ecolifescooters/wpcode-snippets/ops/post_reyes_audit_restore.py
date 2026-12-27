#!/usr/bin/env python3
"""
EcoLife Scooters & Odoo 20 — Auditoría y Cierre Post-Reyes (07/01/2027)
-----------------------------------------------------------------------
Verifica de forma segura (por defecto en modo --dry-run, sin escrituras):
  1. Estado de los 6 patinetes de la campaña «DESCUENTO DE NAVIDAD Y REYES»
     en WooCommerce (precio regular, sale_price, date_on_sale_to = 2027-01-06T23:59:59).
  2. Estado de las 6 reglas promocionales (#393–#398) en Odoo 20 (Tarifa Pública PVP #1).
  3. Estado del cupón QR ECOLIFE15 (#57563) y resumen anónimo (sin PII) de pedidos de campaña.
  4. Con --apply-restore (solo a ejecutar tras el 06/01/2027 si se desea volver a precios previos
     al 23/12/2026), restaura desde backup_precios_navidad_23_12_2026.json.

Seguridad:
  - Sin credenciales en código: lee ECOLIFE_WP_USER, ECOLIFE_WP_PASS, ODOO_URL, ODOO_DB,
    ODOO_USER y ODOO_PASS desde variables de entorno.
  - Nunca imprime PII de clientes (sin nombres, correos, teléfonos ni direcciones).
"""

import argparse
import json
import os
import re
import sys
import time
import xmlrpc.client
from pathlib import Path

import requests
from bs4 import BeautifulSoup

sys.stdout.reconfigure(encoding="utf-8")

BASE_ECOLIFE = os.environ.get("ECOLIFE_BASE_URL", "https://ecolifescooters.com").rstrip("/")
UA = "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36"
EXPECTED_SALE_TO = "2027-01-06T23:59:59"
PROMO_IDS = [55806, 55551, 55542, 55452, 55466, 57285]
ODOO_TMPL_IDS = [1427, 1489, 1488, 1485, 1486, 1526]


def wc_login_and_nonce():
    user = os.environ.get("ECOLIFE_WP_USER", "")
    pwd = os.environ.get("ECOLIFE_WP_PASS", "")
    if not user or not pwd:
        raise RuntimeError("Faltan ECOLIFE_WP_USER / ECOLIFE_WP_PASS en variables de entorno.")

    s = requests.Session()
    s.headers.update({"User-Agent": UA})
    s.cookies.set("wordpress_test_cookie", "WP%20Cookie%20check", domain="ecolifescooters.com", path="/")
    rg = s.get(f"{BASE_ECOLIFE}/road/?nocache={int(time.time())}", timeout=45)
    sp = BeautifulSoup(rg.text, "html.parser")
    ld = {
        "log": user,
        "pwd": pwd,
        "wp-submit": "Acceder",
        "redirect_to": f"{BASE_ECOLIFE}/wp-admin/",
        "testcookie": "1",
    }
    for inp in sp.select("form#loginform input[type='hidden']"):
        if inp.get("name") and inp.get("name") not in ld:
            ld[inp["name"]] = inp.get("value", "")
    rl = s.post(f"{BASE_ECOLIFE}/road/", data=ld, timeout=45, allow_redirects=True)
    if "/wp-admin" not in rl.url:
        raise RuntimeError(f"Login WP fallido: {rl.url}")

    rn = s.get(f"{BASE_ECOLIFE}/wp-admin/post-new.php?post_type=product", timeout=45)
    m = re.search(r'wpApiSettings\s*=\s*\{[^}]*"nonce"\s*:\s*"([a-f0-9]+)"', rn.text) or re.search(
        r'createNonceMiddleware\(\s*"([a-f0-9]+)"', rn.text
    )
    if not m:
        raise RuntimeError("No se encontró nonce REST de WooCommerce.")
    return s, {"X-WP-Nonce": m.group(1), "Content-Type": "application/json"}


def audit_woocommerce(s, hdrs, since_iso="2026-12-22T00:00:00"):
    print("=== 1. AUDITORÍA WOOCOMMERCE (6 PATINETES Y VIGENCIA 6 ENE) ===")
    product_report = []
    for pid in PROMO_IDS:
        rp = s.get(f"{BASE_ECOLIFE}/wp-json/wc/v3/products/{pid}", headers=hdrs, timeout=30)
        rp.raise_for_status()
        p = rp.json()
        entry = {
            "id": pid,
            "name": p["name"],
            "type": p["type"],
            "price": p.get("price"),
            "regular_price": p.get("regular_price"),
            "sale_price": p.get("sale_price"),
            "on_sale": p.get("on_sale"),
            "date_on_sale_to": p.get("date_on_sale_to"),
            "vars_checked": 0,
            "vars_schedule_ok": True,
        }
        if p["type"] == "variable":
            rv = s.get(
                f"{BASE_ECOLIFE}/wp-json/wc/v3/products/{pid}/variations",
                params={"per_page": 100},
                headers=hdrs,
                timeout=30,
            )
            rv.raise_for_status()
            vlist = rv.json()
            entry["vars_checked"] = len(vlist)
            entry["vars_schedule_ok"] = all(v.get("date_on_sale_to") == EXPECTED_SALE_TO for v in vlist)
            entry["date_on_sale_to"] = vlist[0].get("date_on_sale_to") if vlist else None
        else:
            entry["vars_schedule_ok"] = entry["date_on_sale_to"] == EXPECTED_SALE_TO
        product_report.append(entry)
        print(json.dumps(entry, ensure_ascii=False))

    # Cupón QR ECOLIFE15 (#57563)
    rc = s.get(f"{BASE_ECOLIFE}/wp-json/wc/v3/coupons/57563", headers=hdrs, timeout=30)
    coupon_info = {}
    if rc.status_code == 200:
        cj = rc.json()
        coupon_info = {
            "id": cj["id"],
            "code": cj["code"],
            "amount": cj["amount"],
            "usage_count": cj["usage_count"],
            "usage_limit_per_user": cj["usage_limit_per_user"],
            "individual_use": cj["individual_use"],
        }
        print("\n=== 2. ESTADO CUPÓN QR ECOLIFE15 (#57563) ===")
        print(json.dumps(coupon_info, ensure_ascii=False))

    # Pedidos desde 22/12/2026 (100 % sin PII)
    ro = s.get(
        f"{BASE_ECOLIFE}/wp-json/wc/v3/orders",
        params={"after": since_iso, "per_page": 50},
        headers=hdrs,
        timeout=35,
    )
    orders_summary = []
    if ro.status_code == 200:
        for o in ro.json():
            coupons = [cl.get("code") for cl in o.get("coupon_lines", [])]
            items = [
                {"product_id": li.get("product_id"), "sku": li.get("sku"), "qty": li.get("quantity"), "total": li.get("total")}
                for li in o.get("line_items", [])
            ]
            has_promo_scooter = any(li["product_id"] in PROMO_IDS for li in items)
            orders_summary.append({
                "order_id": o["id"],
                "date": o.get("date_created"),
                "status": o.get("status"),
                "total": o.get("total"),
                "payment_method": o.get("payment_method"),
                "coupons": coupons,
                "has_promo_scooter": has_promo_scooter,
                "items_count": len(items),
            })
        print(f"\n=== 3. PEDIDOS EN CAMPAÑA DESDE {since_iso} (SIN PII · TOTAL: {len(orders_summary)}) ===")
        for osum in orders_summary:
            print(json.dumps(osum, ensure_ascii=False))

    return {"products": product_report, "coupon": coupon_info, "orders": orders_summary}


def audit_odoo():
    odoo_url = os.environ.get("ODOO_URL", "https://eco-volt.odoo.com").rstrip("/")
    odoo_db = os.environ.get("ODOO_DB", "eco-volt")
    odoo_user = os.environ.get("ODOO_USER", "")
    odoo_pass = os.environ.get("ODOO_PASS", "")
    if not odoo_user or not odoo_pass:
        print("\n=== 4. AUDITORÍA ODOO OMITIDA (sin ODOO_USER / ODOO_PASS en entorno) ===")
        return None

    common = xmlrpc.client.ServerProxy(f"{odoo_url}/xmlrpc/2/common", allow_none=True)
    uid = common.authenticate(odoo_db, odoo_user, odoo_pass, {})
    if not uid:
        raise RuntimeError("Autenticación Odoo fallida.")
    models = xmlrpc.client.ServerProxy(f"{odoo_url}/xmlrpc/2/object", allow_none=True)

    rules = models.execute_kw(
        odoo_db,
        uid,
        odoo_pass,
        "product.pricelist.item",
        "search_read",
        [[["pricelist_id", "=", 1], ["product_tmpl_id", "in", ODOO_TMPL_IDS]]],
        {"fields": ["id", "product_tmpl_id", "fixed_price", "date_start", "date_end"]},
    )
    print(f"\n=== 4. AUDITORÍA ODOO 20 TARIFA PÚBLICA #1 ({len(rules)} REGLAS ACTIVAS) ===")
    for r in sorted(rules, key=lambda x: x["id"]):
        print(json.dumps({
            "rule_id": r["id"],
            "template": r["product_tmpl_id"],
            "base_sin_iva": r["fixed_price"],
            "pvp_21_check": round(r["fixed_price"] * 1.21, 2),
            "date_start_utc": r["date_start"],
            "date_end_utc": r["date_end"],
        }, ensure_ascii=False))
    return rules


def restore_from_backup(s, hdrs, backup_path: Path, apply_changes: bool):
    data = json.loads(backup_path.read_text(encoding="utf-8"))
    print(f"\n=== 5. PLAN DE RESTAURACIÓN POST-REYES ({'APLICANDO' if apply_changes else 'DRY-RUN · 0 ESCRITURAS'}) ===")
    for pid_str, pinfo in data["products"].items():
        pid = int(pid_str)
        if pinfo["type"] == "simple":
            payload = {
                "regular_price": str(pinfo.get("regular_price") or pinfo.get("price") or ""),
                "sale_price": str(pinfo.get("sale_price") or ""),
                "date_on_sale_from": "",
                "date_on_sale_to": "",
            }
            print(f"  [SIMPLE #{pid}] {pinfo['name']} -> {payload}")
            if apply_changes:
                r = s.put(f"{BASE_ECOLIFE}/wp-json/wc/v3/products/{pid}", headers=hdrs, data=json.dumps(payload), timeout=35)
                r.raise_for_status()
        else:
            batch = [
                {
                    "id": v["id"],
                    "regular_price": str(v.get("regular_price") or v.get("price") or ""),
                    "sale_price": str(v.get("sale_price") or ""),
                    "date_on_sale_from": "",
                    "date_on_sale_to": "",
                }
                for v in pinfo.get("variations", [])
            ]
            print(f"  [VARIABLE #{pid}] {pinfo['name']} ({len(batch)} vars) -> reg={batch[0]['regular_price']} sale={batch[0]['sale_price']}")
            if apply_changes:
                r = s.post(
                    f"{BASE_ECOLIFE}/wp-json/wc/v3/products/{pid}/variations/batch",
                    headers=hdrs,
                    data=json.dumps({"update": batch}),
                    timeout=45,
                )
                r.raise_for_status()


def main():
    ap = argparse.ArgumentParser(description="Auditoría campaña Navidad/Reyes y restaurador post-Reyes (EcoLife + Odoo).")
    ap.add_argument("--backup", default="", help="Ruta a backup_precios_navidad_23_12_2026.json")
    ap.add_argument("--apply-restore", action="store_true", help="Ejecuta restauración real en WooCommerce (solo post 6 de enero).")
    args = ap.parse_args()

    s, hdrs = wc_login_and_nonce()
    audit_woocommerce(s, hdrs)
    audit_odoo()

    if args.backup:
        bp = Path(args.backup)
        if not bp.exists():
            raise FileNotFoundError(f"No existe backup: {bp}")
        restore_from_backup(s, hdrs, bp, apply_changes=args.apply_restore)
    print("\n[OK] Auditoría post-Reyes finalizada.")


if __name__ == "__main__":
    main()
