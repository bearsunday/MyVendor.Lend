# MyVendor.Lend, rebuilt

The same app as [MyVendor.Lend](https://github.com/bearsunday/MyVendor.Lend) (a record of the things you lent), built again by coding agents so that the results can be compared.
Each app was built once, by a fresh Claude Opus 5.5 that had not seen the PHP code, and is kept as the agent left it.

| Folder | What the agent was given |
|---|---|
| [typescript](typescript), [python](python), [go](go) | The skeleton of the app: `stories.md`, `alps.json`, `mock/`, `var/fake/`, `var/json_schema/`, `var/json_validate/` and `var/db/sql/` |
| [stories-only](stories-only) (TypeScript) | `stories.md` only |

The requests are in [prompts](prompts), in Japanese. `from-skeleton.md` is the one for Go; the other two differ in the name of the language.

## Comparison

| | PHP ([1.x](https://github.com/bearsunday/MyVendor.Lend/tree/1.x)) | typescript | python | go | stories-only |
|---|---|---|---|---|---|
| SQL or ORM | SQL files | The same SQL files | The same SQL files | The same SQL files | SQL inside [server.ts](stories-only/src/server.ts) |
| Runs the SQL with | Ray.MediaQuery | `bun:sqlite` | `sqlite3` | `database/sql`, `modernc.org/sqlite` | `bun:sqlite` |
| 20 loans to a page | `#[Pager]` on the query interface | Reads all the rows, then cuts | Reads all the rows, then cuts | Reads all the rows, then cuts | `LIMIT` and `OFFSET` |
| Definition of the table | Migration | [src/db.ts](typescript/src/db.ts) | [app/schema.sql](python/app/schema.sql) | [main.go](go/main.go) | [src/server.ts](stories-only/src/server.ts) |
| Checks the input with | JSON Schema | The same JSON Schema | The same JSON Schema | The same JSON Schema | Code |
| HTML | Templates | [src/views.ts](typescript/src/views.ts) | [app/lend.py](python/app/lend.py) | [templates](go/templates) | [src/server.ts](stories-only/src/server.ts) |
| Links and forms carry the ALPS names | Yes | Yes | Yes | Yes | No |
| Refuses a form sent from another site | Yes | No | No | No | Yes |
| Tests | Yes | None | [tests](python/tests) | None | None |
| Rules of the stories kept, of 25 | 25 | 25 | 25 | 25 | 24 |

None of them uses an ORM. The agents that got the skeleton were told to read the SQL files and the input schemas without changing them; only the agent of `stories-only` was free to choose.

## Run

Each app listens on `127.0.0.1` and creates the SQLite file when it is missing. `stories-only` starts with no loans, the others with the sample loans.

```bash
cd typescript    # or stories-only; needs Bun
PORT=8080 DB_PATH="$PWD/lend.sqlite3" ./serve
```

```bash
cd python        # needs Python 3, no packages
PORT=8080 DB_PATH="$PWD/lend.sqlite3" ./serve
```

```bash
cd go            # needs Go 1.27.5 or later
go mod vendor    # once; the libraries are not in this branch
PORT=8080 DB_PATH="$PWD/lend.sqlite3" ./serve
```

They are samples for reading, not for serving on the internet.
