"""End-to-end tests: start ./serve on a temp DB and drive it over HTTP."""
import datetime
import http.client
import json
import os
import re
import socket
import subprocess
import sys
import tempfile
import time
import unittest
from pathlib import Path
from urllib.parse import urlencode

ROOT = Path(__file__).resolve().parent.parent
sys.path.insert(0, str(ROOT / "app"))
from schema_validator import errors  # noqa: E402

JST = datetime.timezone(datetime.timedelta(hours=9))
TODAY = datetime.datetime.now(JST).date()
LOAN_SCHEMA = json.loads((ROOT / "var/json_schema/loan.json").read_text())
INDEX_SCHEMA = json.loads((ROOT / "var/json_schema/loanIndex.json").read_text())
NOT_FOUND = "その記録は見つかりません。"
INVALID = "物と相手の名前を 50 文字までで書き、貸した日は今日までの日付にしてください。"
NO_PAGE = "そのページはありません。"


def free_port():
    with socket.socket() as s:
        s.bind(("127.0.0.1", 0))
        return s.getsockname()[1]


def unesc(s):
    import html
    return html.unescape(s)


def parse_index(body):
    loans = []
    for tr in re.findall(r"<tr>(.*?)</tr>", body, re.S)[1:]:
        ret = re.search(r'class="returnedOn" datetime="([^"]*)"', tr)
        loans.append({
            "loanId": re.search(r'class="loanId" hidden>([^<]*)<', tr).group(1),
            "itemName": unesc(re.search(r'class="itemName">([^<]*)<', tr).group(1)),
            "borrowerName": unesc(re.search(r'class="borrowerName"[^>]*>([^<]*)<', tr).group(1)),
            "lentOn": re.search(r'class="lentOn" datetime="([^"]*)"', tr).group(1),
            "returned": 'data-returned="true"' in tr,
            "returnedOn": ret.group(1) if ret else None,
        })
    return {
        "page": int(re.search(r'class="page">(\d+)<', body).group(1)),
        "lastPage": int(re.search(r'class="lastPage">(\d+)<', body).group(1)),
        "loans": loans,
    }


def parse_loan(body):
    ret = re.search(r'class="returnedOn" datetime="([^"]*)"', body)
    return {
        "loanId": re.search(r'class="loanId" hidden>([^<]*)<', body).group(1),
        "itemName": unesc(re.search(r'<h1 class="itemName">([^<]*)<', body).group(1)),
        "borrowerName": unesc(re.search(r'<dd class="borrowerName">([^<]*)<', body).group(1)),
        "lentOn": re.search(r'class="lentOn" datetime="([^"]*)"', body).group(1),
        "returned": 'data-returned="true"' in body,
        "returnedOn": ret.group(1) if ret else None,
    }


class AppTest(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        cls.tmp = tempfile.TemporaryDirectory()
        cls.db = os.path.join(cls.tmp.name, "sub", "lend.sqlite3")
        cls.port = free_port()
        env = dict(os.environ, PORT=str(cls.port), DB_PATH=cls.db)
        cls.proc = subprocess.Popen([str(ROOT / "serve")], env=env, stderr=subprocess.DEVNULL)
        for _ in range(100):
            try:
                socket.create_connection(("127.0.0.1", cls.port), timeout=0.1).close()
                break
            except OSError:
                time.sleep(0.05)

    @classmethod
    def tearDownClass(cls):
        cls.proc.terminate()
        cls.proc.wait()
        cls.tmp.cleanup()

    def req(self, method, path, form=None):
        c = http.client.HTTPConnection("127.0.0.1", self.port)
        body = urlencode(form) if form is not None else None
        headers = {"Content-Type": "application/x-www-form-urlencoded"} if form is not None else {}
        c.request(method, path, body=body, headers=headers)
        r = c.getresponse()
        data = r.read().decode("utf-8")
        c.close()
        return r.status, r.getheader("Location"), data

    def get(self, path):
        return self.req("GET", path)

    def post(self, path, form):
        return self.req("POST", path, form)

    def create(self, item="本", who="山田さん", lent_on=None):
        form = {"itemName": item, "borrowerName": who}
        if lent_on is not None:
            form["lentOn"] = lent_on
        status, loc, _ = self.post("/loans", form)
        self.assertEqual(status, 303)
        return loc.split("loanId=")[1]

    def loan(self, loan_id):
        status, _, body = self.get(f"/loan?loanId={loan_id}")
        self.assertEqual(status, 200)
        data = parse_loan(body)
        self.assertEqual(errors(LOAN_SCHEMA, data), [])
        return data

    def all_loans(self):
        first = parse_index(self.get("/")[2])
        loans = list(first["loans"])
        for p in range(2, first["lastPage"] + 1):
            loans += parse_index(self.get(f"/?page={p}")[2])["loans"]
        return loans

    # -------------------------------------------------------------

    def test_01_seeded_index_matches_fake(self):
        status, _, body = self.get("/")
        self.assertEqual(status, 200)
        index = parse_index(body)
        self.assertEqual(errors(INDEX_SCHEMA, index), [])
        expected = json.loads((ROOT / "var/fake/loanIndex.json").read_text())
        self.assertEqual(index["page"], 1)
        self.assertEqual(index["lastPage"], 2)
        self.assertEqual(len(index["loans"]), 20)
        self.assertEqual(index["loans"][0], expected["loans"][0])
        self.assertIn('class="doCreateLoan"', body)
        self.assertIn('class="goLoanIndex"', body)
        page2 = parse_index(self.get("/?page=2")[2])
        self.assertEqual(len(page2["loans"]), 6)
        self.assertEqual(self.get("/?page=3")[0], 404)
        self.assertIn(NO_PAGE, self.get("/?page=3")[2])
        self.assertEqual(self.get("/?page=0")[0], 404)
        self.assertEqual(self.get("/?page=x")[0], 404)
        self.assertEqual(self.get("/nope")[0], 404)

    def test_02_ordering(self):
        loans = self.all_loans()
        open_ = [l for l in loans if not l["returned"]]
        done = [l for l in loans if l["returned"]]
        self.assertEqual(loans, open_ + done)
        self.assertEqual([l["lentOn"] for l in open_], sorted(l["lentOn"] for l in open_))
        self.assertEqual([l["returnedOn"] for l in done], sorted((l["returnedOn"] for l in done), reverse=True))

    def test_03_create_defaults_and_rules(self):
        lid = self.create("傘", "佐藤さん")
        loan = self.loan(lid)
        self.assertEqual(loan["lentOn"], TODAY.isoformat())
        self.assertFalse(loan["returned"])
        self.assertIsNone(loan["returnedOn"])
        self.assertEqual(self.loan(self.create("傘", "佐藤さん", ""))["lentOn"], TODAY.isoformat())
        self.assertEqual(self.loan(self.create("x" * 50, "y" * 50, "2020-01-01"))["lentOn"], "2020-01-01")
        tomorrow = (TODAY + datetime.timedelta(days=1)).isoformat()
        for form in [
            {"itemName": "", "borrowerName": "a"},
            {"itemName": "a", "borrowerName": ""},
            {"itemName": "   ", "borrowerName": "a"},
            {"borrowerName": "a"},
            {"itemName": "x" * 51, "borrowerName": "a"},
            {"itemName": "a", "borrowerName": "a", "lentOn": tomorrow},
            {"itemName": "a", "borrowerName": "a", "lentOn": "2026-02-30"},
            {"itemName": "a", "borrowerName": "a", "lentOn": "2026/01/01"},
        ]:
            status, _, body = self.post("/loans", form)
            self.assertEqual(status, 400, form)
            self.assertIn(INVALID, body)
            self.assertIn('href="/"', body)

    def test_04_return_and_undo(self):
        lid = self.create()
        self.assertEqual(self.post("/loan-return", {"loanId": lid})[0], 303)
        loan = self.loan(lid)
        self.assertTrue(loan["returned"])
        self.assertEqual(loan["returnedOn"], TODAY.isoformat())
        # marking an already returned loan keeps its date
        seeded = next(l for l in self.all_loans() if l["returned"] and l["returnedOn"] != TODAY.isoformat())
        self.post("/loan-return", {"loanId": seeded["loanId"]})
        self.assertEqual(self.loan(seeded["loanId"])["returnedOn"], seeded["returnedOn"])
        self.post("/loan-undo-return", {"loanId": lid})
        loan = self.loan(lid)
        self.assertFalse(loan["returned"])
        self.assertIsNone(loan["returnedOn"])
        self.post("/loan-undo-return", {"loanId": lid})
        self.assertFalse(self.loan(lid)["returned"])

    def test_05_update(self):
        lid = self.create("鍋", "木村さん", "2026-01-02")
        self.post("/loan-return", {"loanId": lid})
        status, loc, _ = self.post("/loan-update", {"loanId": lid, "itemName": "土鍋"})
        self.assertEqual((status, loc), (303, f"/loan?loanId={lid}"))
        loan = self.loan(lid)
        self.assertEqual((loan["itemName"], loan["borrowerName"], loan["lentOn"]), ("土鍋", "木村さん", "2026-01-02"))
        self.assertTrue(loan["returned"])
        self.post("/loan-update", {"loanId": lid, "itemName": "土鍋", "borrowerName": "木村 さん", "lentOn": ""})
        self.assertEqual(self.loan(lid)["lentOn"], "2026-01-02")
        self.assertEqual(self.loan(lid)["borrowerName"], "木村 さん")
        tomorrow = (TODAY + datetime.timedelta(days=1)).isoformat()
        for form in [{"loanId": lid, "itemName": ""}, {"loanId": lid, "lentOn": tomorrow},
                     {"loanId": lid, "borrowerName": "z" * 51}, {"itemName": "a"}]:
            self.assertEqual(self.post("/loan-update", form)[0], 400, form)
        self.assertEqual(self.loan(lid)["itemName"], "土鍋")

    def test_06_delete_and_not_found(self):
        lid = self.create()
        status, loc, _ = self.post("/loan-delete", {"loanId": lid})
        self.assertEqual((status, loc), (303, "/"))
        status, _, body = self.get(f"/loan?loanId={lid}")
        self.assertEqual(status, 404)
        self.assertIn(NOT_FOUND, body)
        self.assertIn('class="goLoanIndex"', body)
        for path in ("/loan-return", "/loan-undo-return", "/loan-delete", "/loan-update"):
            status, _, body = self.post(path, {"loanId": lid})
            self.assertEqual(status, 404, path)
            self.assertIn(NOT_FOUND, body)
        self.assertEqual(self.get("/loan?loanId=bad")[0], 404)
        self.assertEqual(self.get("/loan")[0], 404)

    def test_07_escaping_and_duplicates(self):
        a = self.create("<b>&\"'", "x")
        b = self.create("<b>&\"'", "x")
        self.assertNotEqual(a, b)
        body = self.get(f"/loan?loanId={a}")[2]
        self.assertNotIn("<b>&", body)
        self.assertEqual(self.loan(a)["itemName"], "<b>&\"'")

    def test_08_assets(self):
        c = http.client.HTTPConnection("127.0.0.1", self.port)
        c.request("GET", "/css/level3.css")
        r = c.getresponse()
        self.assertEqual(r.status, 200)
        self.assertIn("text/css", r.getheader("Content-Type"))


class EmptyAndExistingDbTest(unittest.TestCase):
    def test_empty_db_shows_no_loan_and_existing_file_not_reseeded(self):
        sys.path.insert(0, str(ROOT / "app"))
        import lend
        with tempfile.TemporaryDirectory() as d:
            db = os.path.join(d, "x.sqlite3")
            lend.init_db(db)
            conn = lend.connect(db)
            conn.execute("DELETE FROM loans")
            conn.commit()
            conn.close()
            lend.init_db(db)
            status, _, body = lend.App(db).handle("GET", "/", {}, {})
            self.assertEqual(status, 200)
            self.assertIn('<p class="noLoan">まだ記録はありません。</p>', body)
            self.assertIn('<span class="page">1</span> / <span class="lastPage">1</span>', body)
            self.assertEqual(lend.App(db).handle("GET", "/", {"page": "2"}, {})[0], 404)


if __name__ == "__main__":
    unittest.main()
