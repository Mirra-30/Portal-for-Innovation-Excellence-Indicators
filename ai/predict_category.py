import sys
import json

# Basic keyword-based categorization (for beginners)
def predict_category(title, description):
    text = (title + " " + description).lower()

    if any(word in text for word in ["machine learning", "ai", "intelligent", "neural", "predict"]):
        return "Artificial Intelligence & Machine Learning in Engineering"
    elif any(word in text for word in ["sensor", "iot", "connected", "device", "smart"]):
        return "Internet of Things (IoT) & Smart Systems"
    elif any(word in text for word in ["robot", "automation", "control", "servo"]):
        return "Robotics, Automation & Control Systems"
    elif any(word in text for word in ["blockchain", "cybersecurity", "encryption"]):
        return "Blockchain & Cybersecurity in Engineering"
    elif any(word in text for word in ["fluid", "heat transfer", "cfd"]):
        return "Computational Fluid Dynamics & Heat Transfer"
    elif any(word in text for word in ["green", "sustainable", "environment"]):
        return "Sustainable and Green Engineering"
    elif any(word in text for word in ["quantum", "qubit"]):
        return "Quantum Computing Applications"
    elif any(word in text for word in ["material", "simulation", "modeling"]):
        return "Advanced Materials & Computational Modeling"
    else:
        return "Other"

# Get title and description from command line arguments
title = sys.argv[1]
description = sys.argv[2]
predicted = predict_category(title, description)
print(predicted)
