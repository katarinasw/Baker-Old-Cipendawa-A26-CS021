FROM python:3.12-slim
WORKDIR /app
ENV OMP_NUM_THREADS=1 OPENBLAS_NUM_THREADS=1 STOCK_HISTORY_MODE=csv PYTHONDONTWRITEBYTECODE=1
RUN apt-get update && apt-get install -y --no-install-recommends libgomp1 && rm -rf /var/lib/apt/lists/*
COPY requirements-railway.txt .
RUN pip install --no-cache-dir -r requirements-railway.txt
COPY ai_api_app.py model_runtime_versions.json best_stock_forecast_preprocessor.joblib best_stock_forecast.ubj intent_classifier.joblib sentiment_classifier.joblib stock_feature_columns.joblib stok_harian_clean_long.csv stock_policy_demo.json ./
RUN chmod -R a+rX /app
USER 10001
CMD ["sh","-c","exec uvicorn ai_api_app:app --host :: --port ${PORT:-8000}"]
