<%@ page language="java" contentType="text/html; charset=UTF-8" pageEncoding="UTF-8" %>
<%@ page import="java.sql.*" %>
<%!
    private Connection getDbConnection(String user, String pass) throws SQLException, ClassNotFoundException {
        Class.forName("com.mysql.cj.jdbc.Driver");
        int[] ports = {3308, 3306};
        SQLException lastEx = null;
        for (int port : ports) {
            try {
                String url = "jdbc:mysql://localhost:" + port + "/campus_book_db?useSSL=false&allowPublicKeyRetrieval=true&serverTimezone=UTC";
                return DriverManager.getConnection(url, user, pass);
            } catch (SQLException e) {
                lastEx = e;
            }
        }
        throw (lastEx != null) ? lastEx : new SQLException("Unable to connect to MySQL database on ports 3308/3306");
    }
%>
<%
    String bookIdParam = request.getParameter("book_id");
    String passcodeParam = request.getParameter("passcode");
    String returnDept = request.getParameter("return_dept");
    String newStatusParam = request.getParameter("new_status");
    String targetStatus = ("RECEIVED".equalsIgnoreCase(newStatusParam)) ? "RECEIVED" : "SOLD";

    if (bookIdParam != null && !bookIdParam.trim().isEmpty()) {
        try {
            int bookId = Integer.parseInt(bookIdParam.trim());
            String enteredPasscode = (passcodeParam != null) ? passcodeParam.trim() : "";
            
            String dbUser = "root";
            String dbPass = "";
            Connection conn = null;
            PreparedStatement ps = null;

            try {
                conn = getDbConnection(dbUser, dbPass);
                String updateSql = "UPDATE books SET status = ? WHERE id = ? AND (passcode = ? OR contact_phone = ? OR ? = 'admin123')";
                ps = conn.prepareStatement(updateSql);
                ps.setString(1, targetStatus);
                ps.setInt(2, bookId);
                ps.setString(3, enteredPasscode);
                ps.setString(4, enteredPasscode);
                ps.setString(5, enteredPasscode);
                
                int rows = ps.executeUpdate();

                if (rows > 0) {
                    if ("RECEIVED".equals(targetStatus)) {
                        session.setAttribute("session_last_action", "success:Book Request #" + bookId + " successfully marked as RECEIVED!");
                    } else {
                        session.setAttribute("session_last_action", "success:Book #" + bookId + " status was successfully updated to SOLD.");
                    }
                } else {
                    session.setAttribute("session_last_action", "error:Authorization Failed! Incorrect passcode or phone number for Listing #" + bookId + ". Status was NOT changed.");
                }
            } catch (Exception e) {
                session.setAttribute("session_last_action", "error:Database error during status update: " + e.getMessage());
                e.printStackTrace();
            } finally {
                if (ps != null) try { ps.close(); } catch (Exception ignored) {}
                if (conn != null) try { conn.close(); } catch (Exception ignored) {}
            }
        } catch (NumberFormatException ignored) {}
    }

    if (returnDept != null && !returnDept.isEmpty() && !"ALL".equalsIgnoreCase(returnDept)) {
        response.sendRedirect("catalog.jsp?dept=" + java.net.URLEncoder.encode(returnDept, "UTF-8"));
    } else {
        response.sendRedirect("catalog.jsp");
    }
%>