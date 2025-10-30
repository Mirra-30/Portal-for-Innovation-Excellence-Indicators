import sys

def predict_category(title, description):
    text = (title + " " + description).lower()

    if any(word in text for word in ["machine learning", "ai", "intelligent", "neural", "predict"]):
        return "Artificial Intelligence & Machine Learning in Engineering"
    elif any(word in text for word in ["sensor", "iot", "smart", "device"]):
        return "Internet of Things (IoT) & Smart Systems"
    elif any(word in text for word in ["robot", "automation", "control"]):
        return "Robotics, Automation & Control Systems"
    elif any(word in text for word in ["blockchain", "cybersecurity", "encryption"]):
        return "Blockchain & Cybersecurity in Engineering"
    elif any(word in text for word in ["fluid", "heat transfer", "cfd"]):
        return "Computational Fluid Dynamics & Heat Transfer"
    elif any(word in text for word in ["green", "sustainable"]):
        return "Sustainable and Green Engineering"
    elif any(word in text for word in ["quantum", "qubit"]):
        return "Quantum Computing Applications"
    elif any(word in text for word in ["material", "modeling"]):
        return "Advanced Materials & Computational Modeling"
    else:
        return "Other"

title = sys.argv[1]
description = sys.argv[2]
result = predict_category(title, description)
print(result)
