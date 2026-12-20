import os, secrets
os.environ.update(AI_API_KEY=secrets.token_hex(), STOCK_HISTORY_MODE="csv", GEMINI_API_KEY="")
from fastapi.testclient import TestClient
from ai_api_app import app, retrieve_history_stock
client = TestClient(app)
assert client.get("/api/v1/health").json()["status"] == "ok"
assert client.post("/api/v1/intent", json={"text":"tes"}).status_code == 401
client.headers.update({"X-API-Key":os.environ["AI_API_KEY"]})
for route, data in [("intent", {"text":"ada roti?"}), ("sentiment", {"text":"enak sekali"}), ("stock/forecast", {}), ("chat", {"message":"ramalan cuaca"})]:
    res = client.post("/api/v1/"+route, json=data)
    print(route, res.status_code)
    assert res.status_code == 200, res.text[:150]
assert retrieve_history_stock("Cokelat New 2025-03-01")[0][1]["qty"] == 58
