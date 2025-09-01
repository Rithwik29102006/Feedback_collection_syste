import React, { useEffect, useState } from "react";
import { useNavigate } from "react-router-dom";
import axios from "axios";
import ShareModal from "./ShareModal";
// --- I've added icons from lucide-react for a modern look ---
import { Send, Share2, Trash2 } from 'lucide-react';

function Dashboard() {
  const [forms, setForms] = useState([]);
  const [loading, setLoading] = useState(true);
  const navigate = useNavigate();

  const [showShareModal, setShowShareModal] = useState(false);
  const [selectedFormId, setSelectedFormId] = useState(null);

  const handleShare = (formId) => {
    setSelectedFormId(formId);
    setShowShareModal(true);
  };

  useEffect(() => {
    axios
      .get("http://localhost/feedback-api/get_forms.php", {
        withCredentials: true,
      })
      .then((res) => {
        if (res.data.status === "success" && Array.isArray(res.data.forms)) {
          const validForms = res.data.forms.filter((form) => form.id && form.id !== 0);
          const seenIds = new Set();
          const uniqueForms = validForms.filter((form) => {
            if (seenIds.has(form.id)) {
              console.warn(`Duplicate form ID found: ${form.id}`, form);
              return false;
            }
            seenIds.add(form.id);
            return true;
          });
          setForms(uniqueForms);
        } else if (
          res.data.status === "error" &&
          res.data.message.includes("Unauthorized")
        ) {
          alert("Your session has expired. Please log in again.");
          navigate("/login");
        } else {
          setForms([]);
        }
        setLoading(false);
      })
      .catch((err) => {
        console.error("Error fetching forms:", err.message);
        setLoading(false);
      });
  }, [navigate]);

  const handleDelete = (id) => {
    if (!window.confirm("Are you sure you want to delete this form? This action cannot be undone.")) return;

    axios
      .post(
        "http://localhost/feedback-api/delete_form.php",
        { id: id },
        {
          withCredentials: true,
        }
      )
      .then((res) => {
        const data = res.data;
        if (data.status === "success") {
          alert("✅ Form deleted successfully.");
          setForms((prevForms) => prevForms.filter((form) => form.id !== id));
        } else {
          alert("❌ Failed to delete form: " + data.message);
        }
      })
      .catch((err) => {
        let errorMessage = "An unknown error occurred.";
        if (err.response && err.response.data && err.response.data.message) {
            errorMessage = err.response.data.message;
        } else if (err.message) {
            errorMessage = err.message;
        }
        alert("❌ Error deleting form: " + errorMessage);
      });
  };

  const handleRespond = (formId) => {
    navigate(`/respond/${formId}`);
  };

  return (
    <div className="p-6 bg-gray-50 min-h-screen">
      <h2 className="text-3xl font-bold mb-6 text-gray-800">Your Forms</h2>

      {loading ? (
        <p className="text-gray-500">Loading forms...</p>
      ) : forms.length === 0 ? (
        <div className="text-center py-10 bg-white rounded-lg shadow">
          <p className="text-gray-600">No forms found.</p>
          <button
            onClick={() => navigate("/builder")}
            className="mt-4 bg-blue-500 text-white px-6 py-2 rounded-lg font-semibold hover:bg-blue-600 transition-colors"
          >
            Create Your First Form
          </button>
        </div>
      ) : (
        <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
          {forms.map((form) => (
            <div
              key={form.id}
              className="bg-white shadow-lg rounded-lg p-5 border border-gray-200 hover:shadow-xl transition-shadow flex flex-col justify-between"
            >
              <div>
                <h3 className="text-xl font-bold text-gray-900 truncate">
                  {form.title || "Untitled Form"}
                </h3>
                <p className="text-gray-500 text-sm mb-3">
                  Created: {new Date(form.created_at).toLocaleDateString()}
                </p>
                <p className="text-gray-600 text-sm mt-1 h-10 overflow-hidden">
                  {form.description || "No description."}
                </p>
              </div>
              {/* --- STYLING AND ALIGNMENT CHANGES HERE --- */}
              <div className="flex justify-end items-center space-x-3 mt-4 pt-4 border-t">
                <button
                  onClick={() => handleRespond(form.id)}
                  className="flex items-center space-x-2 text-white bg-blue-500 px-3 py-1.5 rounded-lg hover:bg-blue-600 text-sm font-semibold shadow-sm transition-transform transform hover:scale-105"
                >
                  <Send size={16} />
                  <span>Respond</span>
                </button>
                <button
                  onClick={() => handleShare(form.id)}
                  className="flex items-center space-x-2 text-white bg-green-500 px-3 py-1.5 rounded-lg hover:bg-green-600 text-sm font-semibold shadow-sm transition-transform transform hover:scale-105"
                >
                  <Share2 size={16} />
                  <span>Share</span>
                </button>
                <button
                  onClick={() => handleDelete(form.id)}
                  className="flex items-center space-x-2 text-white bg-red-500 px-3 py-1.5 rounded-lg hover:bg-red-600 text-sm font-semibold shadow-sm transition-transform transform hover:scale-105"
                >
                  <Trash2 size={16} />
                  <span>Delete</span>
                </button>
              </div>
            </div>
          ))}
        </div>
      )}

      {showShareModal && (
        <ShareModal
          formId={selectedFormId}
          onClose={() => setShowShareModal(false)}
        />
      )}
    </div>
  );
}

export default Dashboard;
