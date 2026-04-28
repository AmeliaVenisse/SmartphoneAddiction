# predict.py
from flask import Flask, request, jsonify
from flask_cors import CORS
import pickle
import pandas as pd
import numpy as np

# Initialize the Flask application
app = Flask(__name__)
CORS(app)

# Load the trained model pipeline
try:
    with open('model.pkl', 'rb') as f:
        model = pickle.load(f)
except FileNotFoundError:
    print("Error: 'model.pkl' not found. Make sure the model file is in the same directory as the script.")
    model = None

# Define the endpoint for prediction
@app.route('/predict', methods=['POST'])
def predict():
    if model is None:
        return jsonify({'error': 'Model is not loaded.'}), 500

    try:
        # Get the data from the POST request
        data = request.get_json(force=True)

        # The order of columns must match the order used during model training
        # These were the columns in the X dataframe before preprocessing
        required_columns = [
            'age', 'daily_screen_time_hours', 'social_media_hours', 'gaming_hours',
            'work_study_hours', 'sleep_hours', 'notifications_per_day',
            'app_opens_per_day', 'weekend_screen_time', 'gender',
            'stress_level', 'academic_work_impact'
        ]

        # Create a DataFrame from the incoming JSON data
        # The data should be a dictionary of {column: [value]}
        input_data = pd.DataFrame([data], columns=required_columns)

        # Make prediction using the loaded pipeline
        # The pipeline will handle scaling and encoding automatically
        prediction = model.predict(input_data)
        prediction_proba = model.predict_proba(input_data)

        # Extract the prediction result
        result = int(prediction[0])
        confidence = float(np.max(prediction_proba))

        # Create the response
        response = {
            'prediction': result,
            'status': 'Addicted' if result == 1 else 'Not Addicted',
            'confidence': f"{confidence:.2f}"
        }
        return jsonify(response)

    except Exception as e:
        # Return error message if something goes wrong
        return jsonify({'error': str(e)}), 400

# Run the app
if __name__ == '__main__':
    # To run this, open your terminal, navigate to the directory, and run: python predict.py
    # The server will start on http://127.0.0.1:5000
    app.run(debug=False)

