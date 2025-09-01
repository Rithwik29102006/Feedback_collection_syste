import React, { useState, useEffect } from "react";
import { useParams, useNavigate } from "react-router-dom";
import axios from "axios";

import TextInput from "./elements/TextInput";
import TextArea from "./elements/TextArea";
import RadioButtons from "./elements/RadioButtons";
import Checkboxes from "./elements/Checkboxes";
import ScaleQuestion from "./elements/ScaleQuestion";

export default function RespondForm() {
  const { form_id } = useParams(); // Make sure this matches your route parameter
  const navigate = useNavigate();

  const [formDetails, setFormDetails] = useState(null);
  const [questions, setQuestions] = useState([]);
  const [answers, setAnswers] = useState({});
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(null);
  const [respondentName, setRespondentName] = useState("");
  const [respondentEmail, setRespondentEmail] = useState("");
  
  useEffect(() => {
    console.log("Form ID from params:", form_id); // Debug log

    if (!form_id) {
      setError("No form ID provided");
      setLoading(false);
      return;
    }

    axios
      .get(`http://localhost/feedback-api/get_form.php?form_id=${form_id}`, {
        withCredentials: true, // ✅ Include credentials like in Dashboard
      })
      .then((res) => {
        console.log("API Response:", res.data); // Debug log

        if (res.data.status === "success") {
          setFormDetails(res.data.form);
          setQuestions(res.data.questions);

          const initialAnswers = {};
          res.data.questions.forEach((q) => {
            if (
              q.question_type === "rating" ||
              q.question_type === "scale_question"
            ) {
              initialAnswers[q.id] = q.min_value || 3;
            }
          });
          setAnswers(initialAnswers);
        } else {
          console.error("Failed to load form:", res.data.message);
          setError(res.data.message || "Failed to load form");
        }
        setLoading(false);
      })
      .catch((err) => {
        console.error("Error fetching form structure:", err);
        setError(`Network error: ${err.message}`);
        setLoading(false);
      });
  }, [form_id]);

  const handleInputChange = (questionId, value) => {
    setAnswers((prev) => ({ ...prev, [questionId]: value }));
  };

  const handleCheckboxChange = (questionId, option, isChecked) => {
    const currentAnswers = answers[questionId] || [];
    let newAnswers;
    if (isChecked) {
      newAnswers = [...currentAnswers, option];
    } else {
      newAnswers = currentAnswers.filter((item) => item !== option);
    }
    handleInputChange(questionId, newAnswers);
  };

  const handleSubmit = async (e) => {
    e.preventDefault();
    const payload = {
      form_id: form_id,  // Change from formId to form_id
      name: respondentName,
      email: respondentEmail,
      answers: answers,
    };
    try {
      const res = await axios.post(
        "http://localhost/feedback-api/submit_response.php",
        payload
      );
      if (res.data.status === "success") {
        alert("✅ Thank you! Your response has been submitted.");
        navigate("/dashboard");
      } else {
        alert(`❌ Error: ${res.data.message}`);
      }
    } catch (error) {
      console.error("Submission error:", error);
      if (
        error.response &&
        error.response.data &&
        error.response.data.message
      ) {
        alert(`❌ An error occurred: ${error.response.data.message}`);
      } else {
        alert(
          "❌ An error occurred while submitting your response. Could not connect to the server."
        );
      }
    }
  };

  const renderQuestion = (q) => {
    const commonProps = {
      data: {
        id: q.id,
        label: q.question_text,
        description: q.description || "",
        options: q.options || [],
        required: q.is_required,
        min: q.min_value || 1,
        max: q.max_value || 5,
      },
      disabled: false,
    };

    console.log("Rendering question:", q.question_type, q); // Debug log

    switch (q.question_type) {
      case "text":
      case "text_input":
        return (
          <TextInput
            {...commonProps}
            value={answers[q.id] || ""}
            onChange={(e) => handleInputChange(q.id, e.target.value)}
          />
        );
      case "text_area":
        return (
          <TextArea
            {...commonProps}
            value={answers[q.id] || ""}
            onChange={(e) => handleInputChange(q.id, e.target.value)}
          />
        );
      case "multiple_choice":
      case "radio_buttons":
        return (
          <RadioButtons
            {...commonProps}
            selectedValue={answers[q.id]}
            onChange={(value) => handleInputChange(q.id, value)}
          />
        );
      case "boolean":
      case "checkboxes":
        return (
          <Checkboxes
            {...commonProps}
            selectedValues={answers[q.id] || []}
            onChange={(option, checked) =>
              handleCheckboxChange(q.id, option, checked)
            }
          />
        );
      case "rating":
      case "scale_question":
        return (
          <ScaleQuestion
            {...commonProps}
            value={answers[q.id] || q.min_value || 1}
            onChange={(e) => handleInputChange(q.id, e.target.value)}
          />
        );
      default:
        return (
          <div
            key={q.id}
            className="text-red-500 p-4 border border-red-200 rounded-md"
          >
            <p>
              Unsupported question type: <strong>{q.question_type}</strong>
            </p>
            <p>Question: {q.question_text}</p>
            <p>Available options: {JSON.stringify(q.options)}</p>
          </div>
        );
    }
  };

  if (loading) return <p className="text-center p-10">Loading form...</p>;

  if (error) {
    return (
      <div className="text-center p-10">
        <p className="text-red-500 text-xl mb-4">Error loading form:</p>
        <p className="text-red-400 mb-4">{error}</p>
        <p className="text-gray-600 mb-4">Form ID: {form_id}</p>
        <button
          onClick={() => navigate("/dashboard")}
          className="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700"
        >
          Back to Dashboard
        </button>
      </div>
    );
  }

  if (!formDetails) {
    return (
      <div className="text-center p-10">
        <p className="text-red-500 text-xl mb-4">Could not load the form</p>
        <p className="text-gray-600 mb-4">Form ID: {form_id}</p>
        <button
          onClick={() => navigate("/dashboard")}
          className="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700"
        >
          Back to Dashboard
        </button>
      </div>
    );
  }

  return (
    <div className="max-w-3xl mx-auto p-8 bg-gray-50 my-10 rounded-lg shadow-lg">
      <div className="text-center mb-8">
        <h1 className="text-4xl font-bold">{formDetails.title}</h1>
        <p className="text-gray-600 mt-2">{formDetails.description}</p>
      </div>

      <form onSubmit={handleSubmit}>
        <div className="space-y-8">
        <div className="p-6 bg-white border rounded-lg mb-6">
              <label className="block mb-2 font-semibold">Your Name (optional):</label>
              <input
                type="text"
                value={respondentName}
                onChange={(e) => setRespondentName(e.target.value)}
                placeholder="Enter your name"
                className="w-full p-2 border rounded"
              />
          
              <label className="block mt-4 mb-2 font-semibold text-red-600">
                Your Email <span className="text-sm text-gray-500">(required)</span>:
              </label>
              <input
                type="email"
                value={respondentEmail}
                onChange={(e) => setRespondentEmail(e.target.value)}
                placeholder="Enter your email"
                required
                className="w-full p-2 border rounded"
              />
          {questions.map((q, index) => (
              
            
            <div key={q.id} className="p-6 bg-white border rounded-lg">
              <div className="flex items-start">
                <span className="text-lg font-bold text-blue-600 mr-4">
                  {index + 1}.
                </span>
                <div className="flex-1">{renderQuestion(q)}</div>
              </div>
            </div>
          
          ))}
          </div>
        </div>

        <button
          type="submit"
          className="mt-8 w-full bg-blue-600 text-white font-bold py-3 px-4 rounded-lg hover:bg-blue-700 transition-colors"
        >
          Submit Response
        </button>
      </form>
    </div>
  );
}
