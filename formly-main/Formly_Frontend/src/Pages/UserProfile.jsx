import React, { useEffect, useState } from "react";
import { useNavigate } from "react-router-dom";
import "../Pages/UserProfile.css";

export default function UserProfile() {
  const navigate = useNavigate();
  const [user, setUser] = useState({});
  const [loading, setLoading] = useState(true);

  const handleLogout = async () => {
    try {
      const res = await fetch("http://localhost/feedback-api/logout.php", {
        method: "POST",
        credentials: "include",
      });

      const data = await res.json();

      if (data.status === "success") {
        alert(data.message);
        navigate("/login");
      } else {
        alert("❌ Failed to log out: " + data.message);
      }
    } catch (err) {
      console.error("Logout error:", err);
      alert("❌ Network error during logout.");
    }
  };

  const handleEditProfile = () => {
    alert("Edit profile feature coming soon.");
    // Optionally navigate to edit page in the future
    // navigate("/edit-profile");
  };

  const fetchUserProfile = async () => {
    try {
      const res = await fetch("http://localhost/feedback-api/user_profile.php", {
        method: "GET",
        credentials: "include",
      });
      const data = await res.json();
      if (data.status === "success") {
        setUser(data.user);
      } else {
        alert("Failed to fetch user data");
      }
    } catch (err) {
      console.error("User fetch error:", err);
      alert("❌ Error fetching user profile");
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    fetchUserProfile();
  }, []);

  return (
    <div className="user-profile-container">
      <h2 className="profile-header">
        <span>👤</span> My Profile
      </h2>

      {loading ? (
        <p>Loading profile...</p>
      ) : (
        <div className="profile-card">

          <p className="profile-detail">
            <strong>Email:</strong> {user.email || "N/A"}
          </p>

          <p className="profile-detail">
            <strong>Joined:</strong>{" "}
            {user.joined ? new Date(user.joined).toLocaleDateString() : "N/A"}
          </p>

          <div className="button-group">
            <button className="button button-primary" onClick={handleEditProfile}>
              Edit Profile
            </button>
            <button className="button button-danger" onClick={handleLogout}>
              Logout
            </button>
          </div>
        </div>
      )}
    </div>
  );
}
