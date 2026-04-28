"""
train.py - Recreates model.pkl compatible with scikit-learn 1.8.0 and Python 3.14
Run: py train.py
"""

import pandas as pd
import numpy as np
from sklearn.model_selection import train_test_split
from sklearn.preprocessing import StandardScaler, OneHotEncoder
from sklearn.compose import ColumnTransformer
from sklearn.pipeline import Pipeline
from sklearn.ensemble import RandomForestClassifier, GradientBoostingClassifier
from sklearn.linear_model import LogisticRegression
from sklearn.metrics import accuracy_score, classification_report
import pickle
import os

# ─────────────────────────────────────────────
# 1. Load dataset (CSV must be in same folder)
# ─────────────────────────────────────────────
CSV_FILE = 'Smartphone_Usage_And_Addiction_Analysis.csv'

if os.path.exists(CSV_FILE):
    print(f"Loading dataset from {CSV_FILE}...")
    df = pd.read_csv(CSV_FILE)

    # Drop irrelevant columns
    cols_to_drop = [c for c in ['transaction_id', 'user_id', 'addiction_level'] if c in df.columns]
    df = df.drop(cols_to_drop, axis=1)

else:
    # ─────────────────────────────────────────────
    # Fallback: Generate synthetic data if CSV missing
    # ─────────────────────────────────────────────
    print(f"WARNING: '{CSV_FILE}' not found. Generating synthetic training data...")
    np.random.seed(42)
    n = 2000

    genders = np.random.choice(['Male', 'Female', 'Other'], n, p=[0.45, 0.45, 0.10])
    stress   = np.random.choice(['Low', 'Medium', 'High'], n, p=[0.30, 0.40, 0.30])
    impact   = np.random.choice(['Yes', 'No'], n, p=[0.45, 0.55])

    screen   = np.random.uniform(1, 14, n)
    social   = np.clip(screen * np.random.uniform(0.2, 0.6, n), 0, 12)
    gaming   = np.clip(screen * np.random.uniform(0.0, 0.4, n), 0, 8)
    work     = np.clip(screen * np.random.uniform(0.1, 0.5, n), 0, 10)
    sleep    = np.random.uniform(3, 10, n)
    notif    = (screen * 20 + np.random.normal(0, 20, n)).clip(5, 500).astype(int)
    opens    = (screen * 12 + np.random.normal(0, 15, n)).clip(5, 300).astype(int)
    weekend  = np.clip(screen * np.random.uniform(1.0, 2.0, n), 1, 24)
    age      = np.random.randint(13, 65, n)

    stress_score = (stress == 'High').astype(int) * 2 + (stress == 'Medium').astype(int)
    impact_score = (impact == 'Yes').astype(int)
    addicted = (
        (screen > 7) |
        (social > 4) |
        ((stress_score >= 2) & (screen > 5)) |
        ((impact_score == 1) & (screen > 4))
    ).astype(int)

    df = pd.DataFrame({
        'age': age,
        'daily_screen_time_hours': screen.round(1),
        'social_media_hours': social.round(1),
        'gaming_hours': gaming.round(1),
        'work_study_hours': work.round(1),
        'sleep_hours': sleep.round(1),
        'notifications_per_day': notif,
        'app_opens_per_day': opens,
        'weekend_screen_time': weekend.round(1),
        'gender': genders,
        'stress_level': stress,
        'academic_work_impact': impact,
        'addicted_label': addicted
    })

# ─────────────────────────────────────────────
# 2. Define features & target
# ─────────────────────────────────────────────
REQUIRED_COLS = [
    'age', 'daily_screen_time_hours', 'social_media_hours', 'gaming_hours',
    'work_study_hours', 'sleep_hours', 'notifications_per_day',
    'app_opens_per_day', 'weekend_screen_time', 'gender',
    'stress_level', 'academic_work_impact'
]

X = df[REQUIRED_COLS]
y = df['addicted_label']

categorical_features = ['gender', 'stress_level', 'academic_work_impact']
numerical_features   = [c for c in REQUIRED_COLS if c not in categorical_features]

# ─────────────────────────────────────────────
# 3. Preprocessor (sklearn 1.8.0 compatible)
#    remainder='drop' avoids _RemainderColsList issue
# ─────────────────────────────────────────────
preprocessor = ColumnTransformer(
    transformers=[
        ('num', StandardScaler(), numerical_features),
        ('cat', OneHotEncoder(handle_unknown='ignore', sparse_output=False), categorical_features)
    ],
    remainder='drop'   # <-- KEY FIX: avoids _RemainderColsList AttributeError
)

# ─────────────────────────────────────────────
# 4. Train-Test Split
# ─────────────────────────────────────────────
X_train, X_test, y_train, y_test = train_test_split(
    X, y, test_size=0.2, random_state=42, stratify=y
)
print(f"Train: {X_train.shape}, Test: {X_test.shape}")

# ─────────────────────────────────────────────
# 5. Train models & pick best
# ─────────────────────────────────────────────
models = {
    'LogisticRegression':    LogisticRegression(random_state=42, max_iter=1000),
    'RandomForest':          RandomForestClassifier(n_estimators=200, random_state=42),
    'GradientBoosting':      GradientBoostingClassifier(n_estimators=200, random_state=42),
}

try:
    from xgboost import XGBClassifier
    models['XGBoost'] = XGBClassifier(random_state=42, eval_metric='logloss', verbosity=0)
except ImportError:
    print("XGBoost not installed, skipping.")

best_acc   = 0
best_name  = ''
best_model = None

for name, clf in models.items():
    pipe = Pipeline(steps=[('preprocessor', preprocessor), ('classifier', clf)])
    pipe.fit(X_train, y_train)
    acc = accuracy_score(y_test, pipe.predict(X_test))
    print(f"{name}: {acc:.4f}")
    if acc > best_acc:
        best_acc, best_name, best_model = acc, name, pipe

print(f"\nBest model: {best_name} — Accuracy: {best_acc:.4f}")
print(classification_report(y_test, best_model.predict(X_test)))

# ─────────────────────────────────────────────
# 6. Save model
# ─────────────────────────────────────────────
with open('model.pkl', 'wb') as f:
    pickle.dump(best_model, f)
print("model.pkl saved successfully!")

# ─────────────────────────────────────────────
# 7. Quick smoke test
# ─────────────────────────────────────────────
test_row = pd.DataFrame([{
    'age': 22, 'daily_screen_time_hours': 8.5, 'social_media_hours': 4.0,
    'gaming_hours': 3.0, 'work_study_hours': 2.0, 'sleep_hours': 5.5,
    'notifications_per_day': 200, 'app_opens_per_day': 150,
    'weekend_screen_time': 10.0, 'gender': 'Female',
    'stress_level': 'High', 'academic_work_impact': 'Yes'
}])
pred  = best_model.predict(test_row)[0]
proba = best_model.predict_proba(test_row)[0]
print(f"Smoke test → {'Addicted' if pred == 1 else 'Not Addicted'} (confidence: {max(proba):.2f})")
